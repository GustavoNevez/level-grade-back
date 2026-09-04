<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Announcement\Models\Announcement;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Athlete\Models\AthleteAttribute;
use App\Modules\Gamification\Models\Badge;
use App\Modules\Gamification\Models\XpTransaction;
use App\Modules\Goal\Models\Goal;
use App\Modules\Notification\Models\Notification;
use App\Modules\School\Models\School;
use App\Modules\Training\Models\Attendance;
use App\Modules\Training\Models\TrainingSession;
use Carbon\Carbon;
use Database\Seeders\BadgesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Block3Lev66Lev67Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(BadgesSeeder::class);
    }

    public function test_training_rules_enforce_cancellation_window_and_attendance_correction_limit(): void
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

        $futureSession = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'date' => now()->addDay()->toDateString(),
            'time' => '10:00:00',
            'status' => 'scheduled',
        ]);

        $pastSession = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'date' => now()->subDays(2)->toDateString(),
            'time' => '08:00:00',
            'status' => 'scheduled',
        ]);

        Attendance::factory()->create([
            'session_id' => $pastSession->id,
            'athlete_id' => $athlete->id,
            'present' => true,
            'justified' => false,
            'is_highlight' => false,
            'updated_at' => now()->subHours(30),
        ]);

        $attendanceOk = $this->actingAs($coach, 'sanctum')
            ->postJson("/api/v1/training-sessions/{$futureSession->id}/attendance", [
                'attendances' => [
                    [
                        'athlete_id' => $athlete->id,
                        'present' => true,
                        'justified' => false,
                        'is_highlight' => true,
                    ],
                ],
            ]);

        $attendanceOk->assertOk();
        $this->assertDatabaseHas('xp_transactions', [
            'athlete_id' => $athlete->id,
            'reason' => 'highlight',
            'reference_type' => 'training_session',
            'reference_id' => $futureSession->id,
        ]);

        $attendanceLate = $this->actingAs($coach, 'sanctum')
            ->postJson("/api/v1/training-sessions/{$pastSession->id}/attendance", [
                'attendances' => [
                    [
                        'athlete_id' => $athlete->id,
                        'present' => false,
                        'justified' => true,
                        'is_highlight' => false,
                    ],
                ],
            ]);

        $attendanceLate->assertStatus(422);

        $cancelBeforeStart = $this->actingAs($coach, 'sanctum')
            ->patchJson("/api/v1/training-sessions/{$futureSession->id}/status", [
                'status' => 'cancelled',
            ]);

        $cancelBeforeStart->assertOk()
            ->assertJsonPath('status', 'cancelled');

        $cancelAfterStart = $this->actingAs($coach, 'sanctum')
            ->patchJson("/api/v1/training-sessions/{$pastSession->id}/status", [
                'status' => 'cancelled',
            ]);

        $cancelAfterStart->assertStatus(422);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $athleteUser->id,
            'type' => 'training_cancelled',
        ]);
    }

    public function test_coach_can_manage_announcements_with_update_pin_and_unpublish_notifications(): void
    {
        $school = School::factory()->create();

        $coach = User::factory()->create(['school_id' => $school->id]);
        $coach->assignRole('coach');

        $athleteUser = User::factory()->create(['school_id' => $school->id]);
        $athleteUser->assignRole('athlete');
        Athlete::factory()->create(['user_id' => $athleteUser->id]);

        $create = $this->actingAs($coach, 'sanctum')
            ->postJson('/api/v1/announcements', [
                'school_id' => $school->id,
                'title' => 'Treino especial',
                'body' => 'Treino de sábado',
                'pinned' => false,
            ]);

        $create->assertCreated();
        $announcementId = (int) $create->json('id');

        $update = $this->actingAs($coach, 'sanctum')
            ->patchJson("/api/v1/announcements/{$announcementId}", [
                'title' => 'Treino especial atualizado',
            ]);

        $update->assertOk()
            ->assertJsonPath('title', 'Treino especial atualizado');

        $pin = $this->actingAs($coach, 'sanctum')
            ->patchJson("/api/v1/announcements/{$announcementId}/pin", [
                'pinned' => true,
            ]);

        $pin->assertOk()
            ->assertJsonPath('pinned', true);

        $unpublish = $this->actingAs($coach, 'sanctum')
            ->patchJson("/api/v1/announcements/{$announcementId}/unpublish");

        $unpublish->assertOk()
            ->assertJsonPath('published_at', null)
            ->assertJsonPath('pinned', false);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $athleteUser->id,
            'type' => 'announcement_published',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $athleteUser->id,
            'type' => 'announcement_updated',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $athleteUser->id,
            'type' => 'announcement_unpublished',
        ]);
    }

    public function test_coach_dashboard_team_and_training_filters_are_available(): void
    {
        $school = School::factory()->create();

        $coach = User::factory()->create(['school_id' => $school->id]);
        $coach->assignRole('coach');

        $athleteUser = User::factory()->create([
            'school_id' => $school->id,
            'name' => 'Atleta Foco',
        ]);
        $athleteUser->assignRole('athlete');
        $athlete = Athlete::factory()->create([
            'user_id' => $athleteUser->id,
            'position' => 'Atacante',
        ]);
        AthleteAttribute::factory()->create(['athlete_id' => $athlete->id]);

        ReportCard::factory()->create([
            'athlete_id' => $athlete->id,
            'inserted_by' => $coach->id,
            'avg_grade' => 5.5,
            'grades_json' => ['matematica' => 5, 'portugues' => 6],
        ]);

        $session = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'status' => 'scheduled',
            'date' => now()->addDay()->toDateString(),
            'time' => '15:00:00',
        ]);

        Attendance::factory()->create([
            'session_id' => $session->id,
            'athlete_id' => $athlete->id,
            'present' => false,
            'justified' => false,
        ]);

        XpTransaction::create([
            'athlete_id' => $athlete->id,
            'amount' => 50,
            'reason' => 'goal_achieved',
            'reference_type' => 'goal',
            'reference_id' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dashboard = $this->actingAs($coach, 'sanctum')
            ->getJson('/api/v1/coach/dashboard');

        $dashboard->assertOk()
            ->assertJsonStructure([
                'upcoming_trainings',
                'academic_alerts',
                'presence_alerts',
                'latest_achievements',
            ]);
        $this->assertNotEmpty($dashboard->json('academic_alerts'));
        $this->assertNotEmpty($dashboard->json('presence_alerts'));

        $team = $this->actingAs($coach, 'sanctum')
            ->getJson('/api/v1/coach/team?position=Atacante&q=Foco&per_page=10');

        $team->assertOk()
            ->assertJsonPath('total', 1);

        $profile = $this->actingAs($coach, 'sanctum')
            ->getJson("/api/v1/coach/team/{$athlete->id}");

        $profile->assertOk()
            ->assertJsonPath('id', $athlete->id)
            ->assertJsonPath('name', 'Atleta Foco');

        $listByFilter = $this->actingAs($coach, 'sanctum')
            ->getJson('/api/v1/training-sessions?status=scheduled&date_from='.now()->toDateString().'&date_to='.now()->addDays(2)->toDateString());

        $listByFilter->assertOk();
        $this->assertTrue(collect($listByFilter->json())->pluck('id')->contains($session->id));

        $updateSession = $this->actingAs($coach, 'sanctum')
            ->patchJson("/api/v1/training-sessions/{$session->id}", [
                'location' => 'Campo Coberto',
            ]);

        $updateSession->assertOk()
            ->assertJsonPath('location', 'Campo Coberto');
    }

    public function test_athlete_profile_contract_endpoints_cover_dashboard_achievements_evolution_and_trainings(): void
    {
        Carbon::setTestNow(now()->startOfMonth()->addDays(5));

        $school = School::factory()->create();
        $coach = User::factory()->create(['school_id' => $school->id]);
        $coach->assignRole('coach');

        $athleteUser = User::factory()->create(['school_id' => $school->id]);
        $athleteUser->assignRole('athlete');
        $athlete = Athlete::factory()->create([
            'user_id' => $athleteUser->id,
            'xp_total' => 900,
            'level' => 2,
        ]);
        AthleteAttribute::factory()->create(['athlete_id' => $athlete->id]);

        $unlockedBadge = Badge::query()->firstOrFail();
        $athlete->badges()->attach($unlockedBadge->id, [
            'earned_at' => now()->subDay(),
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        XpTransaction::create([
            'athlete_id' => $athlete->id,
            'amount' => 100,
            'reason' => 'attendance',
            'reference_type' => 'training_session',
            'reference_id' => 1,
            'created_at' => now()->subMonths(1),
            'updated_at' => now()->subMonths(1),
        ]);
        XpTransaction::create([
            'athlete_id' => $athlete->id,
            'amount' => 150,
            'reason' => 'goal_achieved',
            'reference_type' => 'goal',
            'reference_id' => 2,
            'created_at' => now()->subDays(1),
            'updated_at' => now()->subDays(1),
        ]);

        Goal::create([
            'athlete_id' => $athlete->id,
            'type' => 'custom',
            'target_value' => 1,
            'reward_type' => 'gift',
            'reward_value' => 'Bola',
            'deadline' => now()->addDays(2)->toDateString(),
            'status' => 'active',
        ]);

        $futureSession = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'date' => now()->addDay()->toDateString(),
            'time' => '09:30:00',
            'status' => 'scheduled',
        ]);
        $otherAthleteUser = User::factory()->create(['school_id' => $school->id]);
        $otherAthleteUser->assignRole('athlete');
        $otherAthlete = Athlete::factory()->create(['user_id' => $otherAthleteUser->id]);
        $otherFutureSession = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'date' => now()->addDay()->toDateString(),
            'time' => '08:00:00',
            'status' => 'scheduled',
        ]);
        $pastSession = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'date' => now()->subDay()->toDateString(),
            'time' => '09:30:00',
            'status' => 'completed',
        ]);
        Attendance::factory()->create([
            'session_id' => $futureSession->id,
            'athlete_id' => $athlete->id,
            'present' => false,
            'justified' => true,
            'is_highlight' => false,
        ]);
        Attendance::factory()->create([
            'session_id' => $otherFutureSession->id,
            'athlete_id' => $otherAthlete->id,
            'present' => true,
            'justified' => false,
            'is_highlight' => false,
        ]);
        Attendance::factory()->create([
            'session_id' => $pastSession->id,
            'athlete_id' => $athlete->id,
            'present' => true,
            'justified' => false,
            'is_highlight' => true,
        ]);

        $dashboard = $this->actingAs($athleteUser, 'sanctum')
            ->getJson('/api/v1/athlete/dashboard');
        $dashboard->assertOk()
            ->assertJsonPath('xp_total', 900)
            ->assertJsonPath('level', 2)
            ->assertJsonPath('next_training.id', $futureSession->id)
            ->assertJsonStructure(['next_training', 'latest_achievement', 'goal_alert']);

        $profile = $this->actingAs($athleteUser, 'sanctum')
            ->getJson('/api/v1/athlete/profile');
        $profile->assertOk()
            ->assertJsonPath('id', $athlete->id)
            ->assertJsonStructure(['attributes', 'stats']);

        $achievements = $this->actingAs($athleteUser, 'sanctum')
            ->getJson('/api/v1/athlete/achievements?per_page=1');
        $achievements->assertOk()
            ->assertJsonPath('xp_history.per_page', 1)
            ->assertJsonStructure(['badges' => ['unlocked', 'locked', 'summary']]);

        $badgeDetail = $this->actingAs($athleteUser, 'sanctum')
            ->getJson("/api/v1/athlete/achievements/badges/{$unlockedBadge->id}");
        $badgeDetail->assertOk()
            ->assertJsonPath('unlocked', true);

        $evolution = $this->actingAs($athleteUser, 'sanctum')
            ->getJson('/api/v1/athlete/evolution');
        $evolution->assertOk()
            ->assertJsonCount(6, 'monthly_xp');

        $futureTrainings = $this->actingAs($athleteUser, 'sanctum')
            ->getJson('/api/v1/athlete/trainings?scope=future&per_page=10');
        $futureTrainings->assertOk();
        $this->assertTrue(
            collect($futureTrainings->json('data'))->pluck('id')->contains($futureSession->id)
        );
        $this->assertFalse(
            collect($futureTrainings->json('data'))->pluck('id')->contains($otherFutureSession->id)
        );

        $trainingDetail = $this->actingAs($athleteUser, 'sanctum')
            ->getJson("/api/v1/athlete/trainings/{$futureSession->id}");
        $trainingDetail->assertOk()
            ->assertJsonPath('attendance_status', 'justified');

        $hiddenTrainingDetail = $this->actingAs($athleteUser, 'sanctum')
            ->getJson("/api/v1/athlete/trainings/{$otherFutureSession->id}");
        $hiddenTrainingDetail->assertNotFound();

        Carbon::setTestNow();
    }
}
