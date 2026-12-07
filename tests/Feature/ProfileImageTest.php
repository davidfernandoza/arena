<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\File;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Bloque V: foto de perfil y logo de empresa (opcionales, disco privado, solo los ve
 * gente de la misma empresa o de plataforma).
 */
class ProfileImageTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Config::string('arena.files.disk'));
    }

    public function test_user_uploads_changes_and_removes_avatar(): void
    {
        $user = $this->companyAdmin();

        $this->actingAs($user)->patch(route('profile.update'), [
            'full_name' => $user->full_name,
            'email' => $user->email, 'document_type' => 'cc', 'document_number' => $user->document_number,
            'avatar' => UploadedFile::fake()->image('yo.png', 512, 512),
        ])->assertSessionHasNoErrors();

        $first = $user->fresh()->id_avatar_file;
        $this->assertNotNull($first);
        Storage::disk(Config::string('arena.files.disk'))->assertExists(File::query()->findOrFail($first)->server_name);

        $this->actingAs($user)->patch(route('profile.update'), [
            'full_name' => $user->full_name,
            'email' => $user->email, 'document_type' => 'cc', 'document_number' => $user->document_number,
            'avatar' => UploadedFile::fake()->image('yo2.png', 512, 512),
        ])->assertSessionHasNoErrors();

        $second = $user->fresh()->id_avatar_file;
        $this->assertNotSame($first, $second);
        $this->assertSoftDeleted('files', ['id' => $first]);

        $this->actingAs($user)->patch(route('profile.update'), [
            'full_name' => $user->full_name,
            'email' => $user->email, 'document_type' => 'cc', 'document_number' => $user->document_number,
            'remove_avatar' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->id_avatar_file);
        $this->assertSoftDeleted('files', ['id' => $second]);
    }

    public function test_saving_profile_without_image_keeps_the_avatar(): void
    {
        $user = $this->companyAdmin();
        $this->actingAs($user)->patch(route('profile.update'), [
            'full_name' => $user->full_name, 'email' => $user->email, 'document_type' => 'cc', 'document_number' => $user->document_number,
            'avatar' => UploadedFile::fake()->image('yo.png', 512, 512),
        ]);
        $fileId = $user->fresh()->id_avatar_file;

        $this->actingAs($user)->patch(route('profile.update'), ['full_name' => 'Otro nombre', 'email' => $user->email, 'document_type' => 'cc', 'document_number' => $user->document_number])
            ->assertSessionHasNoErrors();

        $this->assertSame($fileId, $user->fresh()->id_avatar_file);
    }

    public function test_non_image_files_are_rejected(): void
    {
        $user = $this->companyAdmin();

        foreach ([UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml')] as $file) {
            $this->actingAs($user)->patch(route('profile.update'), [
                'full_name' => $user->full_name, 'email' => $user->email, 'document_type' => 'cc', 'document_number' => $user->document_number, 'avatar' => $file,
            ])->assertSessionHasErrors('avatar');
        }

        $this->assertNull($user->fresh()->id_avatar_file);
    }

    public function test_avatar_is_only_visible_inside_the_company_or_platform(): void
    {
        $owner = $this->companyAdmin();
        $this->actingAs($owner)->patch(route('profile.update'), [
            'full_name' => $owner->full_name, 'email' => $owner->email, 'document_type' => 'cc', 'document_number' => $owner->document_number,
            'avatar' => UploadedFile::fake()->image('yo.png', 512, 512),
        ]);
        $owner->refresh();
        $url = $owner->avatarUrl();
        $this->assertNotNull($url);

        $colleague = User::factory()->create(['id_company' => $owner->id_company]);
        $this->actingAs($colleague)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->companyAdmin())->get($url)->assertNotFound();
        $this->actingAs($this->platformAdmin())->get($url)->assertOk();
    }

    public function test_platform_admin_sets_company_logo_and_only_that_company_sees_it(): void
    {
        $platform = $this->platformAdmin();
        $company = Company::factory()->create();

        $this->actingAs($platform)->put(route('companies.update', $company), [
            'name' => $company->name,
            'is_active' => '1',
            'logo' => UploadedFile::fake()->image('logo.png', 512, 512),
        ])->assertSessionHasNoErrors();

        $company->refresh();
        $this->assertNotNull($company->id_logo_file);

        $member = User::factory()->create(['id_company' => $company->id]);
        $this->actingAs($member)->get((string) $company->logoUrl())->assertOk();
        $this->actingAs($this->companyAdmin())->get((string) $company->logoUrl())->assertNotFound();
    }

    public function test_owner_uploads_logo_in_onboarding_company_step(): void
    {
        $company = Company::factory()->create();
        $owner = $this->companyAdmin($company);
        // Ya guardó "Tus datos" (paso 1): está en el paso de la empresa.
        $company->forceFill(['id_owner' => $owner->id, 'onboarding_step' => 2])->save();

        $this->actingAs($owner)->put(route('onboarding.company'), [
            'name' => 'Acme',
            'logo' => UploadedFile::fake()->image('logo.jpg', 800, 800),
        ])->assertRedirect(route('onboarding.show', ['step' => 3]));

        $this->assertNotNull($company->fresh()->id_logo_file);
    }

    public function test_project_and_team_avatars_are_saved_removed_and_only_visible_in_the_company(): void
    {
        $admin = $this->companyAdmin();

        $this->actingAs($admin)->post(route('teams.store'), [
            'name' => 'Diseño',
            'avatar' => UploadedFile::fake()->image('team.png', 512, 512),
        ])->assertSessionHasNoErrors();
        $team = Team::query()->where('name', 'Diseño')->sole();
        $this->assertNotNull($team->id_avatar_file);

        $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Arena',
            'teams' => [$team->id],
            'avatar' => UploadedFile::fake()->image('proyecto.png', 512, 512),
        ])->assertSessionHasNoErrors();
        $project = Project::query()->where('name', 'Arena')->sole();
        $this->assertNotNull($project->id_avatar_file);

        $this->actingAs($admin)->get((string) $project->avatarUrl())->assertOk();
        $this->actingAs($admin)->get((string) $team->avatarUrl())->assertOk();
        $this->actingAs($this->companyAdmin())->get((string) $project->avatarUrl())->assertNotFound();
        $this->actingAs($this->companyAdmin())->get((string) $team->avatarUrl())->assertNotFound();

        $this->actingAs($admin)->put(route('projects.update', $project), [
            'name' => 'Arena', 'teams' => [$team->id], 'remove_avatar' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertNull($project->fresh()->id_avatar_file);
    }
}
