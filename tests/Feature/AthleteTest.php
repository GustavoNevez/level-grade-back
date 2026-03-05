<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Athlete\Models\Athlete;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AthleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_athlete_can_view_own_profile(): void
    {
        $user = User::factory()->create();
        $user->assignRole('athlete');
        $athlete = Athlete::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/athletes/{$athlete->id}");

        $response->assertOk()
            ->assertJson(['id' => $athlete->id]);
    }

    public function test_athlete_cannot_view_another_athlete_profile(): void
    {
        $user = User::factory()->create();
        $user->assignRole('athlete');
        $otherAthlete = Athlete::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/athletes/{$otherAthlete->id}");

        $response->assertForbidden();
    }
}
