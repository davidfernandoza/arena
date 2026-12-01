<?php

namespace Tests\Feature\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SyncsSoftDeletePivotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_soft_deletes_removed_and_restores_instead_of_duplicating(): void
    {
        $team = Team::factory()->create();
        [$ana, $luis] = User::factory()->count(2)->create(['id_company' => $team->id_company]);

        $team->syncPivot($team->users(), [$ana->id, $luis->id]);
        $team->syncPivot($team->users(), [$luis->id]);

        $this->assertSame([$luis->id], $team->users()->pluck('users.id')->all());
        $this->assertNotNull(DB::table('user_in_team')->where('id_user', $ana->id)->value('deleted_at'));

        $team->syncPivot($team->users(), [$ana->id, $luis->id]);

        $this->assertSame(2, $team->users()->count());
        $this->assertSame(2, DB::table('user_in_team')->where('id_team', $team->id)->count());
    }
}
