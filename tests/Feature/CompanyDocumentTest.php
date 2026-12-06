<?php

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Enums\AreaType;
use App\Models\Area;
use App\Models\Company;
use App\Models\File;
use App\Models\Group;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Bloque W: documentos de la empresa (áreas sin proyecto) y módulo Documentos del menú.
 */
class CompanyDocumentTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Config::string('arena.files.disk'));
        $this->admin = $this->companyAdmin();
    }

    /**
     * Persona de la empresa sin documents.view-all: solo ve lo que le asignan.
     */
    private function employee(): User
    {
        $role = Role::findOrCreate('empleado', 'web');
        $role->syncPermissions(['projects.view', 'tasks.view', 'files.view', 'files.create']);

        return User::factory()->create(['id_company' => $this->admin->id_company])->assignRole($role);
    }

    /**
     * Crea un área de empresa con una carpeta y un archivo, como lo haría el administrador.
     *
     * @param  array<string, mixed>  $data
     */
    private function areaWithFile(array $data = []): Group
    {
        $this->actingAs($this->admin)->post(route('documents.areas.store'), ['name' => 'Recursos humanos', ...$data])
            ->assertSessionHasNoErrors();
        $area = Area::query()->latest('id')->firstOrFail();

        $this->actingAs($this->admin)->post(route('documents.folders.store', $area), ['name' => 'Contratos'])
            ->assertSessionHasNoErrors();
        $folder = $area->groups()->sole();

        $this->actingAs($this->admin)->post(route('documents.folders.files.store', $folder), [
            'files' => [UploadedFile::fake()->create('contrato.pdf', 10, 'application/pdf')],
        ])->assertSessionHasNoErrors();

        return $folder;
    }

    public function test_restricted_document_area_is_hidden_from_people_not_assigned(): void
    {
        $folder = $this->areaWithFile();
        $file = File::sole();
        $outsider = $this->employee();

        $this->actingAs($outsider)->get(route('documents.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('documents/Company')
                ->has('areas', 0)->has('documents.data', 0));
        $this->actingAs($outsider)->get(route('files.show', $file))->assertForbidden();
        $this->actingAs($outsider)->post(route('documents.folders.files.store', $folder), [
            'files' => [UploadedFile::fake()->create('x.pdf', 1, 'application/pdf')],
        ])->assertNotFound();
    }

    public function test_assigned_team_or_person_and_company_wide_areas_are_visible(): void
    {
        $byTeam = $this->employee();
        $byUser = $this->employee();
        $team = Team::factory()->create(['id_company' => $this->admin->id_company]);
        $team->syncPivot($team->users(), [$byTeam->id]);

        $this->areaWithFile(['teams' => [$team->id], 'users' => [$byUser->id]]);
        $file = File::sole();

        foreach ([$byTeam, $byUser] as $user) {
            $this->actingAs($user)->get(route('documents.index'))
                ->assertInertia(fn (Assert $page) => $page->has('areas', 1)->has('documents.data', 1));
            $this->actingAs($user)->get(route('files.show', $file))->assertOk();
        }

        $everyone = $this->employee();
        $this->actingAs($everyone)->get(route('files.show', $file))->assertForbidden();
        $area = Area::sole();
        $this->actingAs($this->admin)->put(route('documents.areas.update', $area), ['name' => $area->name, 'is_company_wide' => true])
            ->assertSessionHasNoErrors();
        $this->actingAs($everyone)->get(route('files.show', $file))->assertOk();
    }

    public function test_other_company_cannot_see_or_edit_the_area(): void
    {
        $this->areaWithFile(['is_company_wide' => true]);
        $area = Area::sole();
        $otherAdmin = $this->companyAdmin(Company::factory()->create());

        $this->actingAs($otherAdmin)->get(route('documents.index'))
            ->assertInertia(fn (Assert $page) => $page->has('areas', 0)->has('documents.data', 0));
        $this->actingAs($otherAdmin)->get(route('files.show', File::sole()))->assertForbidden();
        $this->actingAs($otherAdmin)->put(route('documents.areas.update', $area), ['name' => 'Mío'])->assertNotFound();
    }

    public function test_company_folder_has_no_project_and_activity_keeps_the_company(): void
    {
        $folder = $this->areaWithFile();

        $this->assertNull($folder->projectId());
        $this->assertNull(Area::sole()->id_project);
        $this->assertSame($this->admin->id_company, Activity::query()->where('subject_type', 'group')->sole()->getAttribute('id_company'));
    }

    public function test_main_documents_page_also_lists_project_documents(): void
    {
        $project = app(CreateProject::class)->handle($this->admin->id_company, 'Arena', []);
        $docs = $project->areas()->create(['name' => 'Docs', 'type' => AreaType::Document]);
        $this->assertSame($this->admin->id_company, $docs->id_company, 'Las áreas de proyecto guardan la empresa.');
        $folder = $docs->groups()->create(['name' => 'Manuales']);

        $this->actingAs($this->admin)->post(route('projects.files.store', $project), [
            'owner_type' => 'group',
            'owner_id' => $folder->id,
            'files' => [UploadedFile::fake()->create('manual.pdf', 10, 'application/pdf')],
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get(route('documents.index'))
            ->assertInertia(fn (Assert $page) => $page->has('documents.data', 1)
                ->where('documents.data.0.project_id', $project->id)
                ->has('projects', 1));
    }
}
