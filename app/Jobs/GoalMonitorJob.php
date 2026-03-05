<?php

namespace App\Jobs;

use App\Modules\Gamification\Services\GamificationService;
use App\Modules\Goal\Models\Goal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

class GoalMonitorJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly GamificationService $gamificationService
    ) {}

    public function handle(): void
    {
        $today = Carbon::today();

        $activeGoals = Goal::where('status', 'active')
            ->where(function ($q) use ($today) {
                $q->whereNull('deadline')->orWhere('deadline', '>=', $today);
            })
            ->with('athlete')
            ->get();

        foreach ($activeGoals as $goal) {
            if ($goal->deadline && $goal->deadline->lt($today)) {
                $goal->update(['status' => 'expired']);
                continue;
            }

            $achieved = false;

            if ($goal->type === 'grade') {
                $lastReportCard = $goal->athlete->reportCards()->orderByDesc('year')->orderByDesc('period')->first();
                if ($lastReportCard && (float) $lastReportCard->avg_grade >= (float) $goal->target_value) {
                    $achieved = true;
                }
            } elseif ($goal->type === 'attendance') {
                $lastMonth = Carbon::now()->subMonth();
                $sessionsCount = \App\Modules\Training\Models\TrainingSession::where('school_id', $goal->athlete->user->school_id ?? 0)
                    ->whereBetween('date', [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()])
                    ->count();
                $presentCount = $goal->athlete->attendance()
                    ->where('present', true)
                    ->whereHas('session', fn ($q) => $q->whereBetween('date', [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()]))
                    ->count();
                if ($sessionsCount > 0 && ($presentCount / $sessionsCount * 100) >= (float) $goal->target_value) {
                    $achieved = true;
                }
            }

            if ($achieved) {
                $this->gamificationService->processGoalAchieved($goal->athlete, $goal);
            }
        }

        Goal::where('status', 'active')
            ->where('deadline', '<', $today)
            ->update(['status' => 'expired']);
    }
}
