<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Goal\Models\Goal;
use App\Modules\Goal\Models\WalletTransaction;
use App\Modules\School\Models\School;
use App\Modules\Training\Models\Attendance;
use App\Modules\Training\Models\TrainingSession;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Block1Lev34Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_existing_parent_can_accept_invite_for_multiple_children(): void
    {
        $school = School::factory()->create();

        $parent = User::factory()->create([
            'school_id' => $school->id,
            'password' => Hash::make('secret-123'),
        ]);
        $parent->assignRole('parent');

        $athleteUser = User::factory()->create(['school_id' => $school->id]);
        $athleteUser->assignRole('athlete');
        $athlete = Athlete::factory()->create([
            'user_id' => $athleteUser->id,
            'invite_token' => '123456',
        ]);

        $response = $this->postJson('/api/v1/auth/accept-invite', [
            'token' => '123456',
            'email' => $parent->email,
            'password' => 'secret-123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role', 'permissions'],
            ])
            ->assertJsonPath('user.id', $parent->id);

        $this->assertDatabaseHas('athlete_parents', [
            'athlete_id' => $athlete->id,
            'parent_id' => $parent->id,
        ]);
        $this->assertDatabaseHas('athletes', [
            'id' => $athlete->id,
            'invite_token' => null,
        ]);
        $this->assertDatabaseHas('parent_invitation_histories', [
            'parent_id' => $parent->id,
            'athlete_id' => $athlete->id,
            'status' => 'accepted',
        ]);
    }

    public function test_report_card_supports_update_delete_and_xp_reversal(): void
    {
        $school = School::factory()->create();

        $coach = User::factory()->create(['school_id' => $school->id]);
        $coach->assignRole('coach');

        $athleteUser = User::factory()->create(['school_id' => $school->id]);
        $athleteUser->assignRole('athlete');
        $athlete = Athlete::factory()->create([
            'user_id' => $athleteUser->id,
            'xp_total' => 0,
            'level' => 1,
        ]);

        $create = $this->actingAs($coach, 'sanctum')
            ->postJson("/api/v1/athletes/{$athlete->id}/report-cards", [
                'period' => '1 Bimestre',
                'year' => 2026,
                'grades_json' => [
                    'matematica' => 8,
                    'portugues' => 8,
                ],
            ]);

        $create->assertCreated();
        $reportCardId = (int) $create->json('id');

        $athlete->refresh();
        $this->assertSame(50, (int) $athlete->xp_total);

        $update = $this->actingAs($coach, 'sanctum')
            ->patchJson("/api/v1/athletes/{$athlete->id}/report-cards/{$reportCardId}", [
                'grades_json' => [
                    'matematica' => 7,
                    'portugues' => 7,
                ],
            ]);

        $update->assertOk();
        $athlete->refresh();

        $this->assertSame(0, (int) $athlete->xp_total);
        $this->assertDatabaseHas('xp_transactions', [
            'athlete_id' => $athlete->id,
            'reference_type' => 'report_card',
            'reference_id' => $reportCardId,
            'reason' => 'report_card_reversal',
            'amount' => -50,
        ]);

        $delete = $this->actingAs($coach, 'sanctum')
            ->deleteJson("/api/v1/athletes/{$athlete->id}/report-cards/{$reportCardId}");

        $delete->assertOk()
            ->assertJson(['message' => 'Report card deleted']);

        $this->assertDatabaseMissing('report_cards', ['id' => $reportCardId]);
        $this->assertDatabaseHas('athlete_attributes', [
            'athlete_id' => $athlete->id,
            'academic_score' => 0,
        ]);
    }

    public function test_parent_can_manage_goal_crud_and_filter_wallet_transactions(): void
    {
        $school = School::factory()->create();

        $parent = User::factory()->create(['school_id' => $school->id]);
        $parent->assignRole('parent');

        $athleteOneUser = User::factory()->create(['school_id' => $school->id]);
        $athleteOneUser->assignRole('athlete');
        $athleteOne = Athlete::factory()->create(['user_id' => $athleteOneUser->id]);

        $athleteTwoUser = User::factory()->create(['school_id' => $school->id]);
        $athleteTwoUser->assignRole('athlete');
        $athleteTwo = Athlete::factory()->create(['user_id' => $athleteTwoUser->id]);

        $athleteOne->parents()->attach($parent->id);
        $athleteTwo->parents()->attach($parent->id);

        $create = $this->actingAs($parent, 'sanctum')
            ->postJson('/api/v1/goals', [
                'athlete_id' => $athleteOne->id,
                'type' => 'custom',
                'target_value' => 1,
                'reward_type' => 'gift',
                'reward_value' => 'Bola nova',
            ]);

        $create->assertCreated();
        $goalId = (int) $create->json('id');

        $update = $this->actingAs($parent, 'sanctum')
            ->patchJson("/api/v1/goals/{$goalId}", [
                'reward_value' => 'Chuteira nova',
            ]);

        $update->assertOk()
            ->assertJsonPath('reward_value', 'Chuteira nova');

        Goal::query()->whereKey($goalId)->update(['status' => 'achieved']);
        WalletTransaction::create([
            'goal_id' => $goalId,
            'athlete_id' => $athleteOne->id,
            'amount' => '100',
            'status' => 'pending',
        ]);

        $otherGoal = Goal::factory()->create([
            'athlete_id' => $athleteTwo->id,
            'status' => 'achieved',
            'reward_value' => '50',
        ]);
        WalletTransaction::create([
            'goal_id' => $otherGoal->id,
            'athlete_id' => $athleteTwo->id,
            'amount' => '50',
            'status' => 'pending',
        ]);

        $wallet = $this->actingAs($parent, 'sanctum')
            ->getJson("/api/v1/wallet/transactions?athlete_id={$athleteOne->id}&status=pending");

        $wallet->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.athlete_id', $athleteOne->id)
            ->assertJsonPath('0.status', 'pending');

        $release = $this->actingAs($parent, 'sanctum')
            ->patchJson("/api/v1/goals/{$goalId}/release");

        $release->assertOk();
        $this->assertDatabaseHas('wallet_transactions', [
            'goal_id' => $goalId,
            'athlete_id' => $athleteOne->id,
            'status' => 'delivered',
        ]);
        $this->assertDatabaseHas('goals', [
            'id' => $goalId,
            'status' => 'released',
        ]);

        $delete = $this->actingAs($parent, 'sanctum')
            ->deleteJson("/api/v1/goals/{$goalId}");

        $delete->assertOk()
            ->assertJson(['message' => 'Goal deleted']);
        $this->assertDatabaseMissing('goals', ['id' => $goalId]);
    }

    public function test_parent_children_endpoint_and_training_sessions_are_scoped_to_linked_athletes(): void
    {
        $school = School::factory()->create();

        $coach = User::factory()->create(['school_id' => $school->id]);
        $coach->assignRole('coach');

        $parent = User::factory()->create(['school_id' => $school->id]);
        $parent->assignRole('parent');

        $linkedAthleteOneUser = User::factory()->create(['school_id' => $school->id, 'name' => 'Ana']);
        $linkedAthleteOneUser->assignRole('athlete');
        $linkedAthleteOne = Athlete::factory()->create([
            'user_id' => $linkedAthleteOneUser->id,
            'xp_total' => 320,
            'level' => 2,
        ]);

        $linkedAthleteTwoUser = User::factory()->create(['school_id' => $school->id, 'name' => 'Bruno']);
        $linkedAthleteTwoUser->assignRole('athlete');
        $linkedAthleteTwo = Athlete::factory()->create([
            'user_id' => $linkedAthleteTwoUser->id,
            'xp_total' => 180,
            'level' => 1,
        ]);

        $otherAthleteUser = User::factory()->create(['school_id' => $school->id, 'name' => 'Carlos']);
        $otherAthleteUser->assignRole('athlete');
        $otherAthlete = Athlete::factory()->create(['user_id' => $otherAthleteUser->id]);

        $linkedAthleteOne->parents()->attach($parent->id);
        $linkedAthleteTwo->parents()->attach($parent->id);

        $linkedSessionOne = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'date' => now()->addDay()->toDateString(),
            'time' => '09:00:00',
            'status' => 'scheduled',
        ]);
        $linkedSessionTwo = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'date' => now()->addDays(2)->toDateString(),
            'time' => '11:00:00',
            'status' => 'scheduled',
        ]);
        $otherSession = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'date' => now()->addDay()->toDateString(),
            'time' => '08:00:00',
            'status' => 'scheduled',
        ]);

        Attendance::factory()->create([
            'session_id' => $linkedSessionOne->id,
            'athlete_id' => $linkedAthleteOne->id,
        ]);
        Attendance::factory()->create([
            'session_id' => $linkedSessionTwo->id,
            'athlete_id' => $linkedAthleteTwo->id,
        ]);
        Attendance::factory()->create([
            'session_id' => $otherSession->id,
            'athlete_id' => $otherAthlete->id,
        ]);

        $children = $this->actingAs($parent, 'sanctum')
            ->getJson('/api/v1/parent/children');

        $children->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.name', 'Ana')
            ->assertJsonPath('1.name', 'Bruno');

        $trainings = $this->actingAs($parent, 'sanctum')
            ->getJson('/api/v1/training-sessions?status=scheduled&date_from='.now()->toDateString());

        $trainings->assertOk();
        $this->assertSame(
            [$linkedSessionOne->id, $linkedSessionTwo->id],
            collect($trainings->json())->pluck('id')->all()
        );

        $filteredTrainings = $this->actingAs($parent, 'sanctum')
            ->getJson("/api/v1/training-sessions?athlete_id={$linkedAthleteOne->id}&status=scheduled&date_from=".now()->toDateString());

        $filteredTrainings->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $linkedSessionOne->id);

        $forbiddenAthleteTrainings = $this->actingAs($parent, 'sanctum')
            ->getJson("/api/v1/training-sessions?athlete_id={$otherAthlete->id}&status=scheduled&date_from=".now()->toDateString());

        $forbiddenAthleteTrainings->assertOk()
            ->assertExactJson([]);
    }
}
