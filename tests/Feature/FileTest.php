<?php

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Enums\AreaType;
use App\Models\Comment;
use App\Models\File;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FileTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Config::string('arena.files.disk'));
    }

    private function member(?int $companyId = null): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $role = Role::findOrCreate('miembro', 'web');
        $role->syncPermissions(['projects.view', 'tasks.view', 'comments.create', 'files.view', 'files.create', 'files.delete']);

        return User::factory()->create($companyId ? ['id_company' => $companyId] : [])->assignRole($role);
    }

    /**
     * Usuario del team del proyecto (ve proyecto y todas sus tareas).
     */
    private function owner(): User
    {
        $owner = $this->member();
        $this->project = app(CreateProject::class)->handle($owner->id_company, 'Arena', []);
        $team = Team::factory()->create(['id_company' => $owner->id_company]);
        $team->syncPivot($team->users(), [$owner->id]);
        $this->project->syncPivot($this->project->teams(), [$team->id]);
        $this->task = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $this->project->statuses()->first()->id]);

        return $owner;
    }

    private function upload(User $user, string $type, int $id, UploadedFile $file): TestResponse
    {
        return $this->actingAs($user)->post(route('projects.files.store', $this->project), [
            'owner_type' => $type,
            'owner_id' => $id,
            'files' => [$file],
        ]);
    }

    public function test_upload_to_task_stores_privately_and_links_project(): void
    {
        $owner = $this->owner();

        $this->upload($owner, 'task', $this->task->id, UploadedFile::fake()->create('plan.pdf', 100, 'application/pdf'))
            ->assertSessionHasNoErrors();

        $file = File::sole();
        Storage::disk(Config::string('arena.files.disk'))->assertExists($file->server_name);
        $this->assertSame('plan.pdf', $file->name);
        $this->assertDatabaseHas('model_has_file', ['id_file' => $file->id, 'model_name' => 'task', 'id_model' => $this->task->id, 'id_project' => $this->project->id]);
        $this->assertSame([$file->id], $this->task->files()->pluck('files.id')->all());
    }

    public function test_disallowed_file_type_is_rejected(): void
    {
        $owner = $this->owner();

        $this->upload($owner, 'task', $this->task->id, UploadedFile::fake()->create('virus.html', 10, 'text/html'))
            ->assertSessionHasErrors('files.0');
    }

    public function test_only_people_who_see_the_owner_can_download(): void
    {
        $owner = $this->owner();
        $this->upload($owner, 'task', $this->task->id, UploadedFile::fake()->create('plan.pdf', 10, 'application/pdf'));
        $file = File::sole();
        $outsider = $this->member($owner->id_company);

        $this->actingAs($outsider)->get(route('files.show', $file))->assertForbidden();
        $this->actingAs($owner)->get(route('files.show', $file))->assertOk();
    }

    public function test_only_the_author_attaches_files_to_a_comment(): void
    {
        $owner = $this->owner();
        $other = $this->member($owner->id_company);
        $this->task->syncLinkedUsers([], [$other->id]);
        $comment = Comment::create(['id_user' => $owner->id, 'id_task' => $this->task->id, 'comment' => 'Hola']);

        $this->upload($other, 'comment', $comment->id, UploadedFile::fake()->image('foto.png'))->assertForbidden();
        $this->upload($owner, 'comment', $comment->id, UploadedFile::fake()->image('foto.png'))->assertSessionHasNoErrors();
    }

    public function test_comment_can_be_created_with_attachments(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post(route('projects.tasks.comments.store', [$this->project, $this->task]), [
            'comment' => 'Te adjunto el diseño',
            'files' => [UploadedFile::fake()->image('diseño.png')],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Comment::sole()->files()->count());
    }

    public function test_documents_list_folder_files_and_only_visible_task_files(): void
    {
        $owner = $this->owner();
        $folders = $this->project->areas()->create(['name' => 'Docs', 'type' => AreaType::Document]);
        $folder = $folders->groups()->create(['name' => 'Contratos']);
        $this->upload($owner, 'group', $folder->id, UploadedFile::fake()->create('contrato.pdf', 10, 'application/pdf'));
        $this->upload($owner, 'task', $this->task->id, UploadedFile::fake()->create('plan.pdf', 10, 'application/pdf'));

        // Persona que ve el proyecto por projects.view-all pero no ve la tarea.
        $viewer = $this->member($owner->id_company);
        $viewer->givePermissionTo(['projects.view-all']);

        $this->actingAs($viewer)->get(route('projects.documents.index', $this->project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('documents/Index')
                ->has('documents.data', 1)
                ->where('documents.data.0.file.name', 'contrato.pdf')
                ->has('folders.0.groups', 1));

        $this->actingAs($owner)->get(route('projects.documents.index', [$this->project, 'origin' => 'task']))
            ->assertInertia(fn (Assert $page) => $page->has('documents.data', 1)->where('documents.data.0.task_id', $this->task->id));
    }

    public function test_folder_and_subfolder_can_be_created_from_project_documents(): void
    {
        $owner = $this->owner();
        $owner->givePermissionTo(['areas.create', 'groups.create']);
        $page = route('projects.documents.index', $this->project);

        // Carpeta = área tipo "document", creada sin ir a la configuración del proyecto.
        $this->actingAs($owner)->from($page)
            ->post(route('projects.areas.store', $this->project), ['name' => 'Contratos', 'type' => 'document'])
            ->assertRedirect($page)
            ->assertSessionHas('inertia.flash_data.toast.message', 'Carpeta creada.');
        $folder = $this->project->areas()->where('type', AreaType::Document)->sole();

        $this->actingAs($owner)->from($page)
            ->post(route('projects.groups.store', $this->project), ['id_area' => $folder->id, 'name' => '2026'])
            ->assertRedirect($page)
            ->assertSessionHas('inertia.flash_data.toast.message', 'Subcarpeta creada.');

        $this->actingAs($owner)->get($page)
            ->assertInertia(fn (Assert $inertia) => $inertia->where('folders.0.name', 'Contratos')->where('folders.0.groups.0.name', '2026'));
    }

    public function test_deleting_a_file_hides_it_everywhere(): void
    {
        $owner = $this->owner();
        $this->upload($owner, 'task', $this->task->id, UploadedFile::fake()->create('plan.pdf', 10, 'application/pdf'));
        $file = File::sole();

        $this->actingAs($owner)->delete(route('files.destroy', $file))->assertSessionHasNoErrors();

        $this->assertSoftDeleted($file);
        $this->assertSame(0, $this->task->files()->count());
        $this->assertNotNull(DB::table('model_has_file')->where('id_file', $file->id)->value('deleted_at'));
    }
}
