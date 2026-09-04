<?php

namespace Tests\Feature;

use App\Jobs\MonthlyReportJob;
use App\Models\User;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Training\Models\Attendance;
use App\Modules\Training\Models\TrainingSession;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MonthlyReportJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_job_generates_pdf_and_notifies_parents_with_report_context(): void
    {
        Storage::fake('public');

        Carbon::setTestNow(Carbon::create(2026, 4, 5, 10, 0, 0));

        $athleteUser = User::factory()->create(['name' => 'Athlete One']);
        $athleteUser->assignRole('athlete');
        $athlete = Athlete::factory()->create(['user_id' => $athleteUser->id]);

        $parent = User::factory()->create();
        $parent->assignRole('parent');
        $athlete->parents()->attach($parent->id);

        $session = TrainingSession::factory()->create([
            'date' => Carbon::create(2026, 3, 10, 9, 0, 0),
        ]);

        Attendance::factory()->create([
            'athlete_id' => $athlete->id,
            'session_id' => $session->id,
            'present' => true,
        ]);

        ReportCard::factory()->create([
            'athlete_id' => $athlete->id,
            'created_at' => Carbon::create(2026, 3, 12, 11, 0, 0),
            'updated_at' => Carbon::create(2026, 3, 12, 11, 0, 0),
        ]);

        (new MonthlyReportJob)->handle();

        Storage::disk('public')->assertExists('reports/monthly/2026-03/athlete-'.$athlete->id.'.pdf');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $parent->id,
            'type' => 'monthly_report_ready',
        ]);

        $notification = \App\Modules\Notification\Models\Notification::query()
            ->where('user_id', $parent->id)
            ->latest()
            ->firstOrFail();

        $this->assertSame('2026-03', data_get($notification->data_json, 'context.month'));
        $this->assertSame($athlete->id, data_get($notification->data_json, 'context.athlete_id'));
        $this->assertStringEndsWith('.pdf', (string) data_get($notification->data_json, 'context.report_url'));

        Carbon::setTestNow();
    }
}
