<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Asistente de empresa nueva: solo atrapa al dueño mientras no lo termine.
 */
class OnboardingTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private function owner(): User
    {
        $company = Company::factory()->create();
        $owner = $this->companyAdmin($company);
        $company->forceFill(['id_owner' => $owner->id])->save();

        return $owner;
    }

    public function test_owner_is_redirected_to_pending_step(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->get(route('dashboard'))->assertRedirect(route('onboarding.show'));
        $this->actingAs($owner)->get(route('onboarding.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('onboarding/Index')->where('step', 1));
    }

    public function test_invited_user_and_super_admin_never_enter_onboarding(): void
    {
        $owner = $this->owner();
        $invited = User::factory()->create(['id_company' => $owner->id_company])
            ->assignRole(Config::string('arena.company_admin_role'));
        $platform = $this->platformAdmin($owner->company);

        $this->actingAs($invited)->get(route('dashboard'))->assertOk();
        $this->actingAs($invited)->get(route('onboarding.show'))->assertRedirect(route('dashboard'));
        $this->actingAs($platform)->get(route('dashboard'))->assertOk();
    }

    public function test_owner_completes_steps_and_finishes(): void
    {
        $owner = $this->owner();

        // "Tus datos" y "Empresa" no se pueden saltar.
        $this->actingAs($owner)->post(route('onboarding.next'), ['step' => 1])->assertForbidden();

        $this->actingAs($owner)->put(route('onboarding.profile'), [
            'full_name' => 'Ana Pérez',
            'document_type' => 'cc',
            'document_number' => '52123456',
        ])->assertRedirect(route('onboarding.show', ['step' => 2]));
        $this->assertSame(['Ana Pérez', '52123456'], [$owner->fresh()->full_name, $owner->fresh()->document_number]);

        $this->actingAs($owner)->post(route('onboarding.next'), ['step' => 2])->assertForbidden();

        $this->actingAs($owner)->put(route('onboarding.company'), ['name' => 'Acme'])
            ->assertRedirect(route('onboarding.show', ['step' => 3]));
        $this->assertSame('Acme', $owner->company->fresh()->name);

        $this->actingAs($owner)->post(route('onboarding.finish'))->assertForbidden();

        // Teams, usuarios y proyectos piden al menos un registro para avanzar.
        $this->actingAs($owner)->post(route('onboarding.next'), ['step' => 3])->assertSessionHasErrors('step');
        Team::factory()->create(['id_company' => $owner->id_company]);
        $this->actingAs($owner)->post(route('onboarding.next'), ['step' => 3])->assertRedirect(route('onboarding.show', ['step' => 4]));

        $this->actingAs($owner)->post(route('onboarding.next'), ['step' => 4])->assertSessionHasErrors('step');
        User::factory()->create(['id_company' => $owner->id_company]);
        $this->actingAs($owner)->post(route('onboarding.next'), ['step' => 4])->assertRedirect(route('onboarding.show', ['step' => 5]));

        $this->actingAs($owner)->post(route('onboarding.finish'))->assertSessionHasErrors('step');
        $this->assertNull($owner->company->fresh()->onboarded_at);
        Project::factory()->create(['id_company' => $owner->id_company]);
        $this->actingAs($owner)->post(route('onboarding.finish'))->assertRedirect(route('dashboard'));

        $this->assertNotNull($owner->company->fresh()->onboarded_at);
        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
    }

    public function test_teams_and_projects_step_send_members_leader_and_teams_for_editing(): void
    {
        $owner = $this->owner();
        $owner->company->forceFill(['onboarding_step' => 5])->save();
        $member = User::factory()->create(['id_company' => $owner->id_company]);
        $team = Team::factory()->create(['id_company' => $owner->id_company]);
        $team->syncPivot($team->users(), [$member->id]);
        $team->setLeader($member->id);
        $project = Project::factory()->create(['id_company' => $owner->id_company]);
        $project->syncPivot($project->teams(), [$team->id]);

        $this->actingAs($owner)->get(route('onboarding.show', ['step' => 5]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('teams.0.users', [$member->id])
                ->where('teams.0.id_leader', $member->id)->where('projects.0.teams', [$team->id]));
    }

    public function test_people_invited_to_a_team_count_as_its_members_when_choosing_teams(): void
    {
        Notification::fake();
        $owner = $this->owner();
        $owner->company->forceFill(['onboarding_step' => 5])->save();
        $team = Team::factory()->create(['id_company' => $owner->id_company]);

        $this->actingAs($owner)->post(route('invitations.store'), [
            'full_name' => 'Luis Gómez',
            'email' => 'luis@example.com',
            'id_role' => Role::findByName('cliente', 'web')->id,
            'teams' => [$team->id],
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->get(route('onboarding.show', ['step' => 5]))
            ->assertInertia(fn (Assert $page) => $page->where('teamOptions.0.members', ['Luis Gómez']));
    }

    public function test_users_step_lists_the_owner_with_their_team(): void
    {
        $owner = $this->owner();
        $owner->company->forceFill(['onboarding_step' => 4])->save();
        $team = Team::factory()->create(['id_company' => $owner->id_company, 'name' => 'Administrativo']);
        $team->syncPivot($team->users(), [$owner->id]);

        $this->actingAs($owner)->get(route('onboarding.show', ['step' => 4]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('me.id', $owner->id)
                ->where('me.email', $owner->email)
                ->where('me.role', Config::string('arena.company_admin_role'))
                ->where('me.teams.0.name', 'Administrativo'));
    }

    public function test_owner_can_change_their_own_teams(): void
    {
        $owner = $this->owner();
        $owner->company->forceFill(['onboarding_step' => 4])->save();
        $admin = Team::factory()->create(['id_company' => $owner->id_company, 'name' => 'Administrativo']);
        $admin->syncPivot($admin->users(), [$owner->id]);
        $dev = Team::factory()->create(['id_company' => $owner->id_company]);
        $foreign = Team::factory()->create();

        $this->actingAs($owner)->put(route('onboarding.my-teams'), ['teams' => [$dev->id]])->assertSessionHasNoErrors();
        $this->assertSame([$dev->id], $owner->teams()->pluck('teams.id')->all());

        $this->actingAs($owner)->put(route('onboarding.my-teams'), ['teams' => [$foreign->id]])->assertSessionHasErrors('teams.0');
    }

    public function test_deleting_project_from_onboarding_returns_to_the_step(): void
    {
        $owner = $this->owner();
        $owner->company->forceFill(['onboarding_step' => 5])->save();
        $project = Project::factory()->create(['id_company' => $owner->id_company]);
        $step = route('onboarding.show', ['step' => 5]);

        $this->actingAs($owner)->from($step)->delete(route('projects.destroy', $project))->assertRedirect($step);
        $this->assertSoftDeleted($project);
    }

    public function test_profile_step_requires_name_and_unique_document(): void
    {
        $owner = $this->owner();
        $other = User::factory()->create();

        $this->actingAs($owner)->put(route('onboarding.profile'), [
            'full_name' => '',
            'document_type' => 'cc',
            'document_number' => $other->document_number,
        ])->assertSessionHasErrors(['full_name', 'document_number']);

        $this->assertSame(1, $owner->company->fresh()->onboarding_step);
    }

    public function test_user_of_inactive_company_cannot_enter(): void
    {
        $admin = $this->companyAdmin(Company::factory()->inactive()->create());

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_platform_admin_cannot_deactivate_own_company(): void
    {
        $platform = $this->platformAdmin();
        $other = Company::factory()->create();

        $this->actingAs($platform)->put(route('companies.update', $platform->company), ['name' => $platform->company->name, 'is_active' => '0'])
            ->assertSessionHasErrors('is_active');
        $this->actingAs($platform)->put(route('companies.update', $other), ['name' => $other->name, 'is_active' => '0'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($other->fresh()->is_active);
    }
}
