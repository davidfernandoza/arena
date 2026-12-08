<?php

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private Task $task;

    private function member(?int $companyId = null): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $role = Role::findOrCreate('miembro', 'web');
        $role->syncPermissions(['projects.view', 'tasks.view', 'comments.create']);

        return User::factory()->create($companyId ? ['id_company' => $companyId] : [])->assignRole($role);
    }

    /**
     * Autor vinculado a una tarea del proyecto.
     */
    private function author(): User
    {
        $author = $this->member();
        $this->project = app(CreateProject::class)->handle($author->id_company, 'Arena', []);
        $this->task = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $this->project->statuses()->first()->id]);
        $this->task->syncLinkedUsers([$author->id], []);

        return $author;
    }

    private function storeRoute(): string
    {
        return route('projects.tasks.comments.store', [$this->project, $this->task]);
    }

    public function test_author_comments_and_mentions_someone_who_sees_the_task(): void
    {
        $author = $this->author();
        $colleague = $this->member($author->id_company);
        $this->task->syncLinkedUsers([$author->id], [$colleague->id]);

        $this->actingAs($author)->post($this->storeRoute(), ['comment' => 'Hola @Ana', 'mentions' => [$colleague->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame([$colleague->id], Comment::sole()->mentions()->pluck('users.id')->all());
    }

    public function test_comment_is_saved_as_clean_html_and_old_plain_text_is_shown_as_paragraphs(): void
    {
        $author = $this->author();

        $this->actingAs($author)->post($this->storeRoute(), [
            'comment' => '<p>Hola <strong>@Ana</strong><script>alert(1)</script></p><ul><li>uno</li></ul>',
        ])->assertSessionHasNoErrors();

        $saved = html_entity_decode((string) Comment::sole()->comment);
        $this->assertStringContainsString('<strong>@Ana</strong>', $saved);
        $this->assertStringContainsString('<li>uno</li>', $saved);
        $this->assertStringNotContainsString('script', $saved);

        // Formato sin texto cuenta como vacío.
        $this->actingAs($author)->post($this->storeRoute(), ['comment' => '<p></p>'])->assertSessionHasErrors('comment');

        // Comentario viejo en texto plano: se muestra escapado y en párrafos.
        Comment::create(['id_user' => $author->id, 'id_task' => $this->task->id, 'comment' => 'a < b
linea 2']);
        $this->actingAs($author)->get(route('projects.tasks.index', [$this->project, 'task' => $this->task->id]))
            ->assertInertia(fn (Assert $page) => $page->where('comments.1.comment', '<p>a &lt; b<br />linea 2</p>'));
    }

    public function test_cannot_mention_someone_who_cannot_see_the_task(): void
    {
        $author = $this->author();
        $outsider = $this->member($author->id_company);

        $this->actingAs($author)->post($this->storeRoute(), ['comment' => 'Hola', 'mentions' => [$outsider->id]])
            ->assertSessionHasErrors('mentions');
    }

    public function test_replies_are_only_one_level_deep(): void
    {
        $author = $this->author();
        $parent = Comment::create(['id_user' => $author->id, 'id_task' => $this->task->id, 'comment' => 'Principal']);
        $reply = Comment::create(['id_user' => $author->id, 'id_task' => $this->task->id, 'comment' => 'Respuesta', 'id_comment_response' => $parent->id]);

        $this->actingAs($author)->post($this->storeRoute(), ['comment' => 'OK', 'id_comment_response' => $parent->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($author)->post($this->storeRoute(), ['comment' => 'No', 'id_comment_response' => $reply->id])
            ->assertSessionHasErrors('id_comment_response');
    }

    public function test_opening_a_task_records_views_once_and_lists_comments(): void
    {
        $author = $this->author();
        $reader = $this->member($author->id_company);
        $this->task->syncLinkedUsers([$author->id], [$reader->id]);
        $comment = Comment::create(['id_user' => $author->id, 'id_task' => $this->task->id, 'comment' => 'Revisar']);
        $url = route('projects.tasks.index', [$this->project, 'task' => $this->task->id]);

        $this->actingAs($reader)->get($url)
            ->assertInertia(fn (Assert $page) => $page->where('openTask.id', $this->task->id)->has('comments', 1));
        $this->actingAs($reader)->get($url);
        $this->actingAs($author)->get($url);

        $this->assertSame(1, DB::table('comment_views')->where('id_comment', $comment->id)->count(), 'Sin duplicados y sin contar al autor.');
        $this->assertSame([$reader->id], $comment->viewers()->pluck('users.id')->all());
    }

    public function test_only_the_author_edits_a_comment(): void
    {
        $author = $this->author();
        $other = $this->member($author->id_company);
        $this->task->syncLinkedUsers([$author->id], [$other->id]);
        $comment = Comment::create(['id_user' => $author->id, 'id_task' => $this->task->id, 'comment' => 'Original']);

        $this->actingAs($other)->put(route('projects.tasks.comments.update', [$this->project, $this->task, $comment]), ['comment' => 'X'])
            ->assertForbidden();
    }
}
