<?php

namespace App\Jobs;

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Services\BadgeService;
use App\Modules\Gamification\Services\XpService;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

class MonthlyAttendanceXpJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly XpService $xpService,
        private readonly BadgeService $badgeService
    ) {}

    public function handle(): void
    {
        $lastMonth = Carbon::now()->subMonth();
        $start = $lastMonth->copy()->startOfMonth();
        $end = $lastMonth->copy()->endOfMonth();

        $sessionIds = TrainingSession::whereBetween('date', [$start, $end])->pluck('id');

        if ($sessionIds->isEmpty()) {
            return;
        }

        $athletes = Athlete::with('attendance')->get();

        foreach ($athletes as $athlete) {
            $totalSessions = $sessionIds->count();
            $presentCount = $athlete->attendance()
                ->where('present', true)
                ->whereIn('session_id', $sessionIds)
                ->count();

            if ($totalSessions > 0 && $presentCount >= $totalSessions) {
                $this->xpService->credit($athlete->id, 80, 'perfect_monthly_attendance');
                $this->badgeService->checkAndAwardBadges($athlete->id);
            }
        }
    }
}
