<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\School\Models\School;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Training\Models\TrainingSession;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_coach_can_create_training_session(): void
    {
        $school = School::factory()->create();
        $user = User::factory()->create(['school_id' => $school->id]);
        $user->assignRole('coach');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/training-sessions', [
                'school_id' => $school->id,
                'date' => now()->addDay()->format('Y-m-d'),
                'time' => '14:00',
                'location' => 'Campo Principal',
            ]);

        $response->assertCreated()
            ->assertJson(['school_id' => $school->id]);
    }
}
