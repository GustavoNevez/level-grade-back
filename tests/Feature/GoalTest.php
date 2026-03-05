<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Goal\Models\Goal;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_athlete_can_list_own_goals(): void
    {
        $user = User::factory()->create();
        $user->assignRole('athlete');
        $athlete = Athlete::factory()->create(['user_id' => $user->id]);
        Goal::factory()->create(['athlete_id' => $athlete->id, 'status' => 'active']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/goals');

        $response->assertOk()
            ->assertJsonCount(1);
    }
}
