<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Services\GamificationService;
use App\Modules\Goal\Models\Goal;
use App\Modules\Notification\Models\Notification;
use App\Modules\School\Models\School;
use Database\Seeders\BadgesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Block1Lev35NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(BadgesSeeder::class);
    }

    public function test_notifications_unread_count_and_mark_read_flow(): void
    {
        $user = User::factory()->create();
        $user->assignRole('athlete');

        $n1 = Notification::factory()->create([
            'user_id' => $user->id,
            'read_at' => null,
        ]);
        Notification::factory()->create([
            'user_id' => $user->id,
            'read_at' => now(),
        ]);

        $count = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/notifications/unread-count');

        $count->assertOk()
            ->assertJson(['unread_count' => 1]);

        $mark = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/notifications/{$n1->id}/read");

        $mark->assertOk();

        $countAfter = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/notifications/unread-count');

        $countAfter->assertOk()
            ->assertJson(['unread_count' => 0]);
    }

    public function test_event_matrix_creates_profile_notifications_with_deeplink_payload(): void
    {
        $school = School::factory()->create();

        $admin = User::factory()->create(['school_id' => $school->id]);
        $admin->assignRole('admin');

        $coach = User::factory()->create(['school_id' => $school->id]);
        $coach->assignRole('coach');

        $parent = User::factory()->create(['school_id' => $school->id]);
        $parent->assignRole('parent');

        $athleteUser = User::factory()->create(['school_id' => $school->id]);
        $athleteUser->assignRole('athlete');
        $athlete = Athlete::factory()->create([
            'user_id' => $athleteUser->id,
            'xp_total' => 0,
            'level' => 1,
        ]);
        $athlete->parents()->attach($parent->id);

        $createSession = $this->actingAs($coach, 'sanctum')
            ->postJson('/api/v1/training-sessions', [
                'school_id' => $school->id,
                'date' => now()->addDay()->format('Y-m-d'),
                'time' => '16:30',
                'location' => 'Campo 1',
            ]);

        $createSession->assertCreated();
        $sessionId = (int) $createSession->json('id');

        $this->assertNotificationTypeWithScreen($athleteUser->id, 'training_scheduled', 'TrainingSessionDetail');
        $this->assertNotificationTypeWithScreen($parent->id, 'training_scheduled', 'TrainingSessionDetail');
        $this->assertNotificationTypeWithScreen($admin->id, 'training_scheduled', 'TrainingSessionDetail');

        $attendance = $this->actingAs($coach, 'sanctum')
            ->postJson("/api/v1/training-sessions/{$sessionId}/attendance", [
                'attendances' => [
                    [
                        'athlete_id' => $athlete->id,
                        'present' => false,
                        'justified' => false,
                    ],
                ],
            ]);
        $attendance->assertOk();

        $this->assertNotificationTypeWithScreen($parent->id, 'presence_alert', 'TrainingSessionDetail');

        $cancel = $this->actingAs($coach, 'sanctum')
            ->patchJson("/api/v1/training-sessions/{$sessionId}/status", [
                'status' => 'cancelled',
            ]);
        $cancel->assertOk();

        $this->assertNotificationTypeWithScreen($athleteUser->id, 'training_cancelled', 'TrainingSessionDetail');

        $announcement = $this->actingAs($coach, 'sanctum')
            ->postJson('/api/v1/announcements', [
                'school_id' => $school->id,
                'title' => 'Aula especial',
                'body' => 'Treino extra no sabado.',
                'pinned' => true,
            ]);
        $announcement->assertCreated();

        $this->assertNotificationTypeWithScreen($athleteUser->id, 'announcement_published', 'Announcements');
        $this->assertNotificationTypeWithScreen($parent->id, 'announcement_published', 'Announcements');
        $this->assertNotificationTypeWithScreen($admin->id, 'announcement_published', 'Announcements');

        $reportCard = $this->actingAs($coach, 'sanctum')
            ->postJson("/api/v1/athletes/{$athlete->id}/report-cards", [
                'period' => '1 Bimestre',
                'year' => 2026,
                'grades_json' => [
                    'matematica' => 5,
                    'portugues' => 5,
                ],
            ]);
        $reportCard->assertCreated();

        $this->assertNotificationTypeWithScreen($parent->id, 'academic_alert', 'ReportCardDetail');

        $goal = Goal::factory()->create([
            'athlete_id' => $athlete->id,
            'status' => 'active',
            'type' => 'custom',
            'reward_type' => 'gift',
            'reward_value' => '100',
        ]);

        app(GamificationService::class)->processGoalAchieved($athlete, $goal);

        $this->assertNotificationTypeWithScreen($athleteUser->id, 'goal_achieved', 'GoalDetail');
        $this->assertNotificationTypeWithScreen($athleteUser->id, 'xp_credited', 'AthleteProgress');
        $this->assertNotificationTypeWithScreen($athleteUser->id, 'badge_unlocked', 'AthleteBadges');
        $this->assertNotificationTypeWithScreen($parent->id, 'goal_achieved', 'GoalDetail');
    }

    private function assertNotificationTypeWithScreen(int $userId, string $type, string $screen): void
    {
        $notification = Notification::query()
            ->where('user_id', $userId)
            ->where('type', $type)
            ->latest()
            ->first();

        $this->assertNotNull($notification, "Missing notification {$type} for user {$userId}");
        $this->assertSame($screen, data_get($notification?->data_json, 'deeplink.screen'));
    }
}
