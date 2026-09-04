<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\School\Models\School;
use App\Modules\Training\Models\Attendance;
use App\Modules\Training\Models\TrainingSession;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Block2Lev73HighlightTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_fetch_highlight_athlete_for_own_school_with_filters(): void
    {
        $context = $this->seedHighlightContext();

        $response = $this->actingAs($context['admin'], 'sanctum')
            ->getJson(
                '/api/v1/admin/highlight-athlete?period=Q1&date_from=2026-03-01&date_to=2026-03-31&coach_id='
                .$context['coach']->id
            );

        $response->assertOk()
            ->assertJsonPath('filters.school_id', $context['school']->id)
            ->assertJsonPath('filters.period', 'Q1')
            ->assertJsonPath('highlight.athlete.id', $context['athlete']->id)
            ->assertJsonPath('highlight.athlete.name', 'Highlight Athlete')
            ->assertJsonPath('highlight.session.coach.id', $context['coach']->id)
            ->assertJsonPath('highlight.session.date', '2026-03-18')
            ->assertJsonPath('highlight.report_card.period', 'Q1');
    }

    public function test_super_admin_must_choose_school_scope_and_can_query_another_school(): void
    {
        $context = $this->seedHighlightContext();

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');

        $missingScope = $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/v1/admin/highlight-athlete');

        $missingScope->assertStatus(422);

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/v1/admin/highlight-athlete?school_id='.$context['school']->id);

        $response->assertOk()
            ->assertJsonPath('filters.school_id', $context['school']->id)
            ->assertJsonPath('highlight.athlete.id', $context['athlete']->id);
    }

    public function test_non_admin_roles_cannot_access_highlight_endpoint(): void
    {
        $context = $this->seedHighlightContext();

        $response = $this->actingAs($context['coach'], 'sanctum')
            ->getJson('/api/v1/admin/highlight-athlete');

        $response->assertForbidden();
    }

    private function seedHighlightContext(): array
    {
        $school = School::factory()->create();
        $otherSchool = School::factory()->create();

        $admin = User::factory()->create(['school_id' => $school->id]);
        $admin->assignRole('admin');

        $coach = User::factory()->create([
            'school_id' => $school->id,
            'name' => 'Coach Highlight',
        ]);
        $coach->assignRole('coach');

        $athleteUser = User::factory()->create([
            'school_id' => $school->id,
            'name' => 'Highlight Athlete',
            'email' => 'highlight.athlete@example.com',
        ]);
        $athleteUser->assignRole('athlete');

        $athlete = Athlete::factory()->create([
            'user_id' => $athleteUser->id,
            'level' => 5,
            'xp_total' => 1200,
            'position' => 'Midfielder',
        ]);

        ReportCard::factory()->create([
            'athlete_id' => $athlete->id,
            'inserted_by' => $coach->id,
            'period' => 'Q1',
            'year' => 2026,
            'avg_grade' => 8.8,
            'grades_json' => ['math' => 9.0],
            'created_at' => '2026-03-10 10:00:00',
            'updated_at' => '2026-03-10 10:00:00',
        ]);

        $session = TrainingSession::factory()->create([
            'school_id' => $school->id,
            'coach_id' => $coach->id,
            'date' => '2026-03-18',
            'time' => '15:00:00',
            'status' => 'completed',
        ]);

        Attendance::factory()->create([
            'session_id' => $session->id,
            'athlete_id' => $athlete->id,
            'present' => true,
            'justified' => false,
            'is_highlight' => true,
            'note' => 'Melhor desempenho da semana',
            'created_at' => '2026-03-18 18:00:00',
            'updated_at' => '2026-03-18 18:00:00',
        ]);

        $otherCoach = User::factory()->create(['school_id' => $otherSchool->id]);
        $otherCoach->assignRole('coach');

        $otherAthleteUser = User::factory()->create(['school_id' => $otherSchool->id]);
        $otherAthleteUser->assignRole('athlete');

        $otherAthlete = Athlete::factory()->create(['user_id' => $otherAthleteUser->id]);

        $otherSession = TrainingSession::factory()->create([
            'school_id' => $otherSchool->id,
            'coach_id' => $otherCoach->id,
            'date' => '2026-03-19',
            'time' => '16:00:00',
            'status' => 'completed',
        ]);

        Attendance::factory()->create([
            'session_id' => $otherSession->id,
            'athlete_id' => $otherAthlete->id,
            'present' => true,
            'justified' => false,
            'is_highlight' => true,
        ]);

        return [
            'school' => $school,
            'admin' => $admin,
            'coach' => $coach,
            'athlete' => $athlete,
        ];
    }
}
