<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * En los listados de personas, el usuario con sesión aparece con "(Yo)" al lado.
 */
class MeLabelTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    public function test_current_user_is_marked_in_people_and_team_member_options(): void
    {
        $admin = $this->companyAdmin();
        $admin->update(['full_name' => 'Ana Pérez']);
        $other = User::factory()->create(['id_company' => $admin->id_company, 'full_name' => 'Juan Gómez']);
        $team = Team::factory()->create(['id_company' => $admin->id_company]);
        $team->syncPivot($team->users(), [$admin->id, $other->id]);

        $this->actingAs($admin)->get(route('projects.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('teamOptions.0.members', ['Ana Pérez (Yo)', 'Juan Gómez']));

        $this->actingAs($admin)->get(route('teams.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('userOptions', fn ($options) => collect($options)->pluck('label')->sort()->values()->all() === ['Ana Pérez (Yo)', 'Juan Gómez']));
    }
}
