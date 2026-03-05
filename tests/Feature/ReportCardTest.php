<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Services\ReportCardService;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Athlete\Models\AthleteAttribute;
use Database\Seeders\BadgesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(BadgesSeeder::class);
    }

    public function test_creating_report_card_updates_academic_score_in_athlete_attributes(): void
    {
        $user = User::factory()->create();
        $user->assignRole('coach');
        $athlete = Athlete::factory()->create(['user_id' => $user->id]);
        AthleteAttribute::factory()->create(['athlete_id' => $athlete->id, 'academic_score' => 0]);

        $grades = ['Matemática' => 8.0, 'Português' => 9.0, 'Ciências' => 7.0];
        $avgGrade = round(array_sum($grades) / count($grades), 2);

        $service = app(ReportCardService::class);
        $service->createReportCard([
            'athlete_id' => $athlete->id,
            'period' => '1º Bimestre',
            'year' => 2025,
            'grades_json' => $grades,
            'inserted_by' => $user->id,
        ]);

        $athlete->refresh();
        $attrs = AthleteAttribute::where('athlete_id', $athlete->id)->first();

        $this->assertEquals($avgGrade, $attrs->academic_score);
    }
}
