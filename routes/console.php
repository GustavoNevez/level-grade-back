<?php

use App\Jobs\GoalMonitorJob;
use App\Jobs\MonthlyAttendanceXpJob;
use App\Jobs\MonthlyReportJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::job(GoalMonitorJob::class)->daily();
Schedule::job(MonthlyAttendanceXpJob::class)->monthlyOn(1, '06:00');
Schedule::job(MonthlyReportJob::class)->monthlyOn(1, '07:00');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
