<?php

namespace Tests\Feature\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BelongsToCompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_only_sees_records_of_their_company(): void
    {
        $user = User::factory()->create();
        $own = Team::factory()->create(['id_company' => $user->id_company]);
        Team::factory()->create();

        $this->actingAs($user);

        $this->assertSame([$own->id], Team::pluck('id')->all());
    }

    public function test_platform_permission_sees_every_company(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('companies.view-all', 'web'));
        Team::factory()->count(2)->create();

        $this->actingAs($user);

        $this->assertSame(2, Team::count());
    }

    public function test_without_logged_user_nothing_is_filtered(): void
    {
        Team::factory()->count(2)->create();

        $this->assertSame(2, Team::count());
    }

    public function test_company_is_filled_from_logged_user_on_create(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->assertSame($user->id_company, Team::create(['name' => 'Backend'])->id_company);
    }
}
