<?php

namespace App\Modules\Gamification\Services;

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Models\Badge;
use App\Modules\Notification\Services\NotificationService;

class BadgeService
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly NotificationService $notificationService
    ) {}

    public function checkAndAwardBadges(int $athleteId): void
    {
        $athlete = Athlete::with(['reportCards', 'goals', 'attendance', 'badges'])->findOrFail($athleteId);
        $earnedBadgeIds = $athlete->badges->pluck('id')->toArray();

        $badges = Badge::all();

        foreach ($badges as $badge) {
            if (in_array($badge->id, $earnedBadgeIds)) {
                continue;
            }

            if ($this->checkCondition($athlete, $badge)) {
                $this->awardBadge($athlete, $badge);
                $earnedBadgeIds[] = $badge->id;
            }
        }
    }

    private function checkCondition(Athlete $athlete, Badge $badge): bool
    {
        $condition = $badge->condition_json;
        $type = $condition['type'] ?? null;

        return match ($type) {
            'first_training', 'attendance_count' => $this->checkAttendanceCount($athlete, $condition),
            'grade_10' => $this->checkGrade10($athlete),
            'avg_9', 'min_avg' => $this->checkAvg9($athlete, $condition),
            'perfect_attendance_2months' => $this->checkPerfectAttendance2Months($athlete),
            'first_goal', 'achieved_count' => $this->checkFirstGoal($athlete),
            '3_goals_streak' => $this->check3GoalsStreak($athlete),
            'veteran_6months' => $this->checkVeteran6Months($athlete),
            '100_trainings' => $this->check100Trainings($athlete),
            'highlight', 'is_highlight' => $this->checkHighlight($athlete),
            'complete_athlete' => $this->checkCompleteAthlete($athlete),
            default => false,
        };
    }

    private function checkAttendanceCount(Athlete $athlete, array $condition): bool
    {
        $min = $condition['attendance_count'] ?? $condition['value'] ?? 1;
        $count = $athlete->attendance()->where('present', true)->count();

        return $count >= $min;
    }

    private function checkGrade10(Athlete $athlete): bool
    {
        foreach ($athlete->reportCards as $rc) {
            $grades = $rc->grades_json ?? [];
            foreach (array_values((array) $grades) as $grade) {
                if ((float) $grade >= 10.0) {
                    return true;
                }
            }
        }

        return false;
    }

    private function checkAvg9(Athlete $athlete, array $condition): bool
    {
        $minAvg = $condition['min_avg'] ?? 9.0;
        $maxAvg = $athlete->reportCards->max('avg_grade') ?? 0;

        return $maxAvg >= $minAvg;
    }

    private function checkPerfectAttendance2Months(Athlete $athlete): bool
    {
        $twoMonthsAgo = now()->subMonths(2);
        $sessionsInPeriod = \App\Modules\Training\Models\TrainingSession::where('date', '>=', $twoMonthsAgo)
            ->where('school_id', $athlete->user->school_id ?? 0)
            ->pluck('id');

        if ($sessionsInPeriod->isEmpty()) {
            return false;
        }

        $totalSessions = $sessionsInPeriod->count();
        $presentCount = $athlete->attendance()
            ->where('present', true)
            ->whereIn('session_id', $sessionsInPeriod)
            ->count();

        return $totalSessions > 0 && $presentCount >= $totalSessions;
    }

    private function checkFirstGoal(Athlete $athlete): bool
    {
        return $athlete->goals()->where('status', 'achieved')->count() >= 1;
    }

    private function check3GoalsStreak(Athlete $athlete): bool
    {
        $achieved = $athlete->goals()->where('status', 'achieved')->orderBy('updated_at')->get();

        return $achieved->count() >= 3;
    }

    private function checkVeteran6Months(Athlete $athlete): bool
    {
        return $athlete->created_at->diffInMonths(now()) >= 6;
    }

    private function check100Trainings(Athlete $athlete): bool
    {
        return $athlete->attendance()->where('present', true)->count() >= 100;
    }

    private function checkHighlight(Athlete $athlete): bool
    {
        return $athlete->attendance()->where('is_highlight', true)->exists();
    }

    private function checkCompleteAthlete(Athlete $athlete): bool
    {
        $attrs = $athlete->attributes;
        if (! $attrs) {
            return false;
        }

        $hasGoodGrades = ($athlete->reportCards->max('avg_grade') ?? 0) >= 8.0;
        $hasAttributes = $attrs->speed + $attrs->technique + $attrs->tactical + $attrs->discipline >= 200;

        return $hasGoodGrades && $hasAttributes;
    }

    private function awardBadge(Athlete $athlete, Badge $badge): void
    {
        $athlete->badges()->attach($badge->id, ['earned_at' => now()]);
        $this->xpService->credit($athlete->id, $badge->xp_reward, 'badge_unlocked', $badge->id, 'badge');

        $this->notificationService->notifyAthleteAndParents(
            $athlete,
            'badge_unlocked',
            'Nova conquista',
            "Badge desbloqueada: {$badge->name}.",
            'AthleteBadges',
            ['athlete_id' => $athlete->id, 'badge_id' => $badge->id],
            ['badge_name' => $badge->name]
        );
    }
}
