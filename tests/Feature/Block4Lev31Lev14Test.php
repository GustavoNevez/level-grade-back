<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Models\Badge;
use App\Modules\Gamification\Models\XpTransaction;
use App\Modules\Goal\Models\Goal;
use App\Modules\School\Models\School;
use App\Modules\Training\Models\Attendance;
use App\Modules\Training\Models\TrainingSession;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Block4Lev31Lev14Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_generate_overview_report_and_export_csv_pdf(): void
    {
        $context = $this->seedSchoolReportData();

        $overview = $this->actingAs($context['admin'], 'sanctum')
            ->getJson('/api/v1/admin/reports/overview?period=Q1&date_from=2026-03-01&date_to=2026-03-31&coach_id='.$context['coach']->id);

        $overview->assertOk()
            ->assertJsonPath('summary.athletes_count', 1)
            ->assertJsonPath('summary.report_cards_count', 1)
            ->assertJsonPath('summary.attendance_total', 1)
            ->assertJsonPath('summary.attendance_present', 1)
            ->assertJsonPath('summary.attendance_rate', 100)
            ->assertJsonPath('filters.period', 'Q1')
            ->assertJsonPath('filters.school_id', $context['school']->id)
            ->assertJsonPath('filters.coach_id', $context['coach']->id);

        $csv = $this->actingAs($context['admin'], 'sanctum')
            ->get('/api/v1/admin/reports/overview/export?format=csv&period=Q1&date_from=2026-03-01&date_to=2026-03-31&coach_id='.$context['coach']->id);

        $csv->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csvContent = $csv->streamedContent();
        $this->assertStringContainsString('section,summary', $csvContent);
        $this->assertStringContainsString('attendance_rate,100', $csvContent);

        $pdf = $this->actingAs($context['admin'], 'sanctum')
            ->get('/api/v1/admin/reports/overview/export?format=pdf&period=Q1&date_from=2026-03-01&date_to=2026-03-31&coach_id='.$context['coach']->id);

        $pdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', (string) $pdf->getContent());
    }

    public function test_admin_can_generate_individual_report_and_export_csv_pdf(): void
    {
        $context = $this->seedSchoolReportData();

        $response = $this->actingAs($context['admin'], 'sanctum')
            ->getJson('/api/v1/admin/reports/athletes/'.$context['athlete']->id.'?period=Q1&date_from=2026-03-01&date_to=2026-03-31&coach_id='.$context['coach']->id);

        $response->assertOk()
            ->assertJsonPath('athlete.id', $context['athlete']->id)
            ->assertJsonPath('athlete.school_id', $context['school']->id)
            ->assertJsonPath('attendance.summary.total', 1)
            ->assertJsonPath('attendance.summary.rate', 100)
            ->assertJsonPath('achievements.xp_total_period', 120);

        $this->assertCount(1, $response->json('report_cards'));
        $this->assertCount(1, $response->json('goals'));
        $this->assertCount(1, $response->json('achievements.badges'));

        $csv = $this->actingAs($context['admin'], 'sanctum')
            ->get('/api/v1/admin/reports/athletes/'.$context['athlete']->id.'/export?format=csv&period=Q1&date_from=2026-03-01&date_to=2026-03-31');

        $csv->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csvContent = $csv->streamedContent();
        $this->assertStringContainsString('section,athlete', $csvContent);
        $this->assertStringContainsString('section,report_cards', $csvContent);

        $pdf = $this->actingAs($context['admin'], 'sanctum')
            ->get('/api/v1/admin/reports/athletes/'.$context['athlete']->id.'/export?format=pdf&period=Q1&date_from=2026-03-01&date_to=2026-03-31');

        $pdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', (string) $pdf->getContent());
    }

    public function test_admin_scope_is_limited_to_own_school_and_super_admin_can_filter_school(): void
    {
        $schoolOne = School::factory()->create();
        $schoolTwo = School::factory()->create();

        $admin = User::factory()->create(['school_id' => $schoolOne->id]);
        $admin->assignRole('admin');

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');

        $coach = User::factory()->create(['school_id' => $schoolTwo->id]);
        $coach->assignRole('coach');

        $athleteUser = User::factory()->create(['school_id' => $schoolTwo->id]);
        $athleteUser->assignRole('athlete');

        $athlete = Athlete::factory()->create([
            'user_id' => $athleteUser->id,
            'xp_total' => 450,
            'level' => 3,
        ]);

        ReportCard::factory()->create([
            'athlete_id' => $athlete->id,
            'inserted_by' => $coach->id,
            'period' => 'Q1',
            'year' => 2026,
            'avg_grade' => 7.0,
            'grades_json' => ['math' => 7.0],
            'created_at' => '2026-03-08 12:00:00',
            'updated_at' => '2026-03-08 12:00:00',
        ]);

        $forbidden = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/overview?school_id='.$schoolTwo->id);

        $forbidden->assertForbidden();

        $notFoundAthlete = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/athletes/'.$athlete->id);

        $notFoundAthlete->assertNotFound();

        $allowedForSuperAdmin = $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/v1/admin/reports/overview?school_id='.$schoolTwo->id.'&period=Q1');

        $allowedForSuperAdmin->assertOk()
            ->assertJsonPath('filters.school_id', $schoolTwo->id)
            ->assertJsonPath('summary.athletes_count', 1)
            ->assertJsonPath('summary.report_cards_count', 1);
    }

    public function test_non_admin_roles_cannot_access_admin_reports(): void
    {
        $school = School::factory()->create();
        $coach = User::factory()->create(['school_id' => $school->id]);
        $coach->assignRole('coach');

        $response = $this->actingAs($coach, 'sanctum')
            ->getJson('/api/v1/admin/reports/overview');

        $response->assertForbidden();
    }

    private function seedSchoolReportData(): array
    {
        $school = School::factory()->create();

        $admin = User::factory()->create(['school_id' => $school->id]);
        $admin->assignRole('admin');

        $coach = User::factory()->create(['school_id' => $school->id]);
        $coach->assignRole('coach');

        $athleteUser = User::factory()->create([
            'school_id' => $school->id,
            'name' => 'Athlete Report',
            'email' => 'athlete.report@example.com',
        ]);
        $athleteUser->assignRole('athlete');

        $athlete = Athlete::factory()->create([
            'user_id' => $athleteUser->id,
            'xp_total' => 900,
            'level' => 4,
            'position' => 'Forward',
        ]);

        ReportCard::factory()->create([
            'athlete_id' => $athlete->id,
            'inserted_by' => $coach->id,
            'period' => 'Q1',
            'year' => 2026,
            'avg_grade' => 8.2,
            'grades_json' => ['math' => 8.0, 'science' => 8.4],
            'created_at' => '2026-03-05 10:00:00',
            'updated_at' => '2026-03-05 10:00:00',
        ]);

        Goal::factory()->create([
            'athlete_id' => $athlete->id,
            'type' => 'grade',
            'target_value' => 8.5,
            'reward_type' => 'gift',
            'reward_value' => 'Soccer ball',
            'status' => 'active',
            'created_at' => '2026-03-07 10:00:00',
            'updated_at' => '2026-03-07 10:00:00',
        ]);

        $trainingSession = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'date' => '2026-03-09',
            'time' => '14:00:00',
            'status' => 'completed',
        ]);

        Attendance::factory()->create([
            'session_id' => $trainingSession->id,
            'athlete_id' => $athlete->id,
            'present' => true,
            'justified' => false,
            'is_highlight' => true,
            'created_at' => '2026-03-09 16:00:00',
            'updated_at' => '2026-03-09 16:00:00',
        ]);

        XpTransaction::create([
            'athlete_id' => $athlete->id,
            'amount' => 120,
            'reason' => 'monthly_performance',
            'reference_type' => 'report',
            'reference_id' => 1,
            'created_at' => '2026-03-10 11:00:00',
            'updated_at' => '2026-03-10 11:00:00',
        ]);

        $badge = Badge::factory()->create([
            'name' => 'Consistent Performer',
            'slug' => 'consistent-performer',
            'category' => 'academic',
            'xp_reward' => 150,
        ]);

        $athlete->badges()->attach($badge->id, [
            'earned_at' => '2026-03-11 09:00:00',
            'created_at' => '2026-03-11 09:00:00',
            'updated_at' => '2026-03-11 09:00:00',
        ]);

        return [
            'school' => $school,
            'admin' => $admin,
            'coach' => $coach,
            'athlete' => $athlete,
        ];
    }
}
