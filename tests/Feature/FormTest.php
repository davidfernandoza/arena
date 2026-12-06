<?php

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Enums\AttributeType;
use App\Enums\FormType;
use App\Models\Form;
use App\Models\ModelAttribute;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\RichText;
use Database\Seeders\ModelAttributesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class FormTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private User $admin;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Config::string('arena.files.disk'));
        $this->admin = $this->companyAdmin();
        $this->project = app(CreateProject::class)->handle($this->admin->id_company, 'Soporte', []);
    }

    private function createForm(FormType $type = FormType::Public): Form
    {
        $this->actingAs($this->admin)->post(route('forms.store'), [
            'name' => 'Reporte de bug',
            'type' => $type->value,
            'task_name_base' => 'Bug',
            'id_group' => $this->project->groups()->sole()->id,
            'id_status' => $this->project->statuses()->first()->id,
        ])->assertSessionHasNoErrors();

        return Form::sole();
    }

    private function addField(Form $form, AttributeType $type, array $extra = []): TestResponse
    {
        return $this->actingAs($this->admin)->post(route('forms.fields.store', $form), [
            'name' => $type->label(),
            'type' => $type->value,
            'position' => 0,
            ...$extra,
        ]);
    }

    public function test_guest_fills_public_form_and_task_gets_consecutive_name_without_creator(): void
    {
        $form = $this->createForm();
        $this->addField($form, AttributeType::TaskName, ['is_required' => true]);
        $this->addField($form, AttributeType::Options, ['options' => [['name' => 'Alta'], ['name' => 'Baja']]]);
        $this->addField($form, AttributeType::Bin);
        [$name, $severity, $attachment] = $form->fields()->get()->all();
        auth()->logout();

        $this->post(route('forms.submit', $form->uuid), [
            'answers' => [
                $name->id => 'Login roto',
                $severity->id => $severity->options()->first()->id,
                $attachment->id => [UploadedFile::fake()->image('captura.png')],
            ],
        ])->assertRedirect(route('forms.fill', $form->uuid));

        $this->post(route('forms.submit', $form->uuid), ['answers' => [$name->id => 'Pago falla']]);

        $this->assertSame(['Bug:Login roto1', 'Bug:Pago falla2'], Task::orderBy('id')->pluck('name')->all());
        $task = Task::orderBy('id')->first();
        $this->assertSame(0, $task->users()->count(), 'Un invitado no queda como creador.');
        $this->assertSame([$form->id_group], $task->groups()->pluck('groups.id')->all());
        $this->assertSame(3, $task->responses()->count());
        $this->assertSame(1, $task->responses()->where('id_attribute', $attachment->id)->sole()->files()->count());
    }

    public function test_form_description_keeps_format_but_is_sanitized(): void
    {
        $form = $this->createForm();

        $this->actingAs($this->admin)->put(route('forms.update', $form), [
            'name' => $form->name,
            'type' => $form->type->value,
            'task_name_base' => $form->task_name_base,
            'id_group' => $form->id_group,
            'id_status' => $form->id_status,
            'description' => '<p><strong>Hola</strong></p><script>alert(1)</script><img src="/files/1"><a href="javascript:alert(1)">x</a>',
        ])->assertSessionHasNoErrors();

        $description = (string) $form->fresh()->description;
        $this->assertStringContainsString('<strong>Hola</strong>', $description);
        $this->assertStringNotContainsString('script', $description);
        $this->assertStringNotContainsString('<img', $description);
        $this->assertStringNotContainsString('javascript', $description);

        auth()->logout();
        $this->get(route('forms.fill', $form->uuid))
            ->assertInertia(fn (Assert $page) => $page->where('form.description', $description));
    }

    public function test_old_plain_text_descriptions_become_safe_paragraphs(): void
    {
        $this->assertSame(
            '<p>Línea 1<br />si a &lt; b &amp; c &gt; d</p><p>Otro párrafo</p>',
            RichText::fromStored("Línea 1\nsi a < b & c > d\n\nOtro párrafo"),
        );
        $this->assertSame('<p>ok</p>', RichText::fromStored('<p onclick="x()">ok</p>'));
        $this->assertNull(RichText::fromStored("  \n "));
    }

    public function test_without_task_name_field_the_name_is_base_and_number(): void
    {
        $form = $this->createForm();
        auth()->logout();

        $this->post(route('forms.submit', $form->uuid), []);

        $this->assertSame('Bug:1', Task::sole()->name);
    }

    public function test_required_fields_and_honeypot_are_validated(): void
    {
        $form = $this->createForm();
        $this->addField($form, AttributeType::Text, ['is_required' => true]);
        auth()->logout();

        $this->post(route('forms.submit', $form->uuid), ['website' => 'spam'])
            ->assertSessionHasErrors(['website', 'answers.'.$form->fields()->sole()->id]);
        $this->assertSame(0, Task::count());
    }

    public function test_closed_form_requires_an_allowed_user(): void
    {
        $form = $this->createForm(FormType::Closed);
        $allowed = User::factory()->create(['id_company' => $this->admin->id_company]);
        $form->syncPivot($form->users(), [$allowed->id]);
        $stranger = User::factory()->create(['id_company' => $this->admin->id_company]);
        auth()->logout();

        $this->get(route('forms.fill', $form->uuid))->assertRedirect(route('login'));
        $this->actingAs($stranger)->get(route('forms.fill', $form->uuid))->assertForbidden();
        $this->actingAs($allowed)->get(route('forms.fill', $form->uuid))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/FormFill')->where('form.name', 'Reporte de bug'));

        $this->actingAs($allowed)->post(route('forms.submit', $form->uuid), [])->assertSessionHasNoErrors();
        $this->assertTrue((bool) Task::sole()->users()->sole()->pivot->is_creator, 'Usuario de la misma empresa queda como creador.');
    }

    public function test_user_of_another_company_fills_public_form_without_creator_link(): void
    {
        $form = $this->createForm();
        $outsider = $this->companyAdmin();

        $this->actingAs($outsider)->get(route('forms.fill', $form->uuid))->assertOk();
        $this->actingAs($outsider)->post(route('forms.submit', $form->uuid), [])->assertSessionHasNoErrors();

        $this->assertSame(0, Task::sole()->users()->count());
    }

    public function test_builder_rules(): void
    {
        $this->seed(ModelAttributesSeeder::class);
        $public = $this->createForm();

        $this->addField($public, AttributeType::TaskName)->assertSessionHasNoErrors();
        $this->addField($public, AttributeType::TaskName)->assertSessionHasErrors('type');
        $this->addField($public, AttributeType::Options, ['options' => []])->assertSessionHasErrors('options');
        $this->addField($public, AttributeType::ModelAttribute, ['id_model_attribute' => ModelAttribute::first()->id])
            ->assertSessionHasErrors('type');
    }

    public function test_closed_form_lists_company_records_and_cannot_become_public(): void
    {
        $this->seed(ModelAttributesSeeder::class);
        $form = $this->createForm(FormType::Closed);
        $users = ModelAttribute::where('model', 'user')->sole();
        $this->addField($form, AttributeType::ModelAttribute, ['id_model_attribute' => $users->id])->assertSessionHasNoErrors();
        User::factory()->create(); // De otra empresa: no debe aparecer.

        $options = $users->optionsFor($form->id_company);
        $this->assertSame([$this->admin->id], array_column($options, 'value'));

        $this->actingAs($this->admin)->put(route('forms.update', $form), [
            'name' => $form->name,
            'type' => FormType::Public->value,
            'task_name_base' => 'Bug',
            'id_group' => $form->id_group,
            'id_status' => $form->id_status,
        ])->assertSessionHasErrors('type');
    }

    public function test_builder_pages_and_task_detail_show_the_responses(): void
    {
        $form = $this->createForm();
        $this->addField($form, AttributeType::Text);
        $field = $form->fields()->sole();

        $this->actingAs($this->admin)->get(route('forms.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('forms/Index')->has('forms.data', 1));
        $this->actingAs($this->admin)->get(route('forms.show', $form))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('forms/Show')->has('form.fields', 1));

        $this->post(route('forms.submit', $form->uuid), ['answers' => [$field->id => 'Se cae al pagar']]);
        $task = Task::sole();

        $this->actingAs($this->admin)->get(route('projects.tasks.index', [$this->project, 'task' => $task->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('openTask.responses.0.field', $field->name)
                ->where('openTask.responses.0.value', 'Se cae al pagar'));
    }

    public function test_group_of_another_company_is_rejected(): void
    {
        $other = $this->companyAdmin();
        $foreign = app(CreateProject::class)->handle($other->id_company, 'Ajeno', []);

        $this->actingAs($this->admin)->post(route('forms.store'), [
            'name' => 'X',
            'type' => 'public',
            'task_name_base' => 'X',
            'id_group' => $foreign->groups()->withoutGlobalScopes()->first()->id,
            'id_status' => $foreign->statuses()->first()->id,
        ])->assertSessionHasErrors('id_group');
    }

    public function test_closed_reception_shows_notice_and_rejects_answers(): void
    {
        $form = $this->createForm();
        $this->addField($form, AttributeType::Text, ['is_required' => true]);

        $this->actingAs($this->admin)->patch(route('forms.responses', $form), ['accepting' => false])
            ->assertSessionHasNoErrors();
        $this->assertFalse($form->fresh()->is_accepting_responses);
        auth()->logout();

        $this->get(route('forms.fill', $form->uuid))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/FormFill')
                ->where('accepting', false)
                ->has('form.fields', 0));
        $this->post(route('forms.submit', $form->uuid), [])
            ->assertSessionHasErrors('form')
            ->assertSessionDoesntHaveErrors('answers.'.$form->fields()->sole()->id);
        $this->assertSame(0, Task::count());

        $this->actingAs($this->admin)->patch(route('forms.responses', $form), ['accepting' => true]);
        auth()->logout();
        $this->post(route('forms.submit', $form->uuid), ['answers' => [$form->fields()->sole()->id => 'Hola']])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Task::count());
    }

    public function test_only_editors_open_or_close_reception(): void
    {
        $form = $this->createForm();
        $outsider = $this->companyAdmin();

        $this->actingAs($outsider)->patch(route('forms.responses', $form), ['accepting' => false])->assertNotFound();
        $this->assertTrue($form->fresh()->is_accepting_responses);
    }

    public function test_duplicate_copies_fields_options_and_users_with_a_new_link(): void
    {
        $form = $this->createForm(FormType::Closed);
        $allowed = User::factory()->create(['id_company' => $this->admin->id_company]);
        $form->syncPivot($form->users(), [$allowed->id]);
        $this->addField($form, AttributeType::Options, ['options' => [['name' => 'Alta'], ['name' => 'Baja']], 'is_required' => true])
            ->assertSessionHasNoErrors();

        $response = $this->actingAs($this->admin)->post(route('forms.duplicate', $form));

        $copy = Form::whereKeyNot($form->id)->sole();
        $response->assertRedirect(route('forms.show', $copy));
        $this->assertSame('Copia de Reporte de bug', $copy->name);
        $this->assertNotSame($form->uuid, $copy->uuid);
        $this->assertSame(0, $copy->task_counter);
        $this->assertTrue($copy->is_accepting_responses);
        $this->assertSame(FormType::Closed, $copy->type);
        $this->assertSame([$allowed->id], $copy->users()->pluck('users.id')->all());

        $field = $copy->fields()->sole();
        $this->assertTrue($field->is_required);
        $this->assertSame(['Alta', 'Baja'], $field->options()->pluck('name')->all());
        $this->assertSame(2, $form->fields()->sole()->options()->count(), 'El original queda igual.');
    }

    public function test_builder_sends_preview_like_the_public_page(): void
    {
        $form = $this->createForm();
        $this->addField($form, AttributeType::TaskName);
        $this->addField($form, AttributeType::Options, ['options' => [['name' => 'Web']], 'position' => 1]);

        $this->actingAs($this->admin)->get(route('forms.show', $form))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('forms/Show')
                ->has('preview', 2)
                ->where('preview.0.type', AttributeType::Text->value)
                ->where('preview.1.options.0.label', 'Web')
                ->where('form.is_accepting_responses', true));
    }
}
