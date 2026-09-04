<?php

namespace App\Modules\Gamification\Services;

use App\Modules\Academic\Models\ReportCard;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Goal\Models\Goal;
use App\Modules\Goal\Models\WalletTransaction;
use App\Modules\Notification\Services\NotificationService;
use App\Modules\Training\Models\Attendance;

class GamificationService
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly BadgeService $badgeService,
        private readonly NotificationService $notificationService
    ) {}

    public function processReportCard(Athlete $athlete, ReportCard $reportCard): void
    {
        $avgGrade = $reportCard->avg_grade;
        $grades = $reportCard->grades_json ?? [];

        if ($avgGrade >= 8.0) {
            $this->xpService->credit($athlete->id, 50, 'report_card_avg', $reportCard->id, 'report_card');
        }
        if ($avgGrade >= 9.0) {
            $this->xpService->credit($athlete->id, 150, 'report_card_avg_bonus', $reportCard->id, 'report_card');
        }

        foreach (array_values((array) $grades) as $grade) {
            if ((float) $grade >= 10.0) {
                $this->xpService->credit($athlete->id, 100, 'grade_10', $reportCard->id, 'report_card');
            }
        }

        $this->badgeService->checkAndAwardBadges($athlete->id);
    }

    public function processAttendance(Athlete $athlete, Attendance $attendance): void
    {
        if ($attendance->present) {
            $amount = $attendance->is_highlight ? 60 : 10;
            $reason = $attendance->is_highlight ? 'highlight' : 'attendance';
            $this->xpService->credit(
                $athlete->id,
                $amount,
                $reason,
                $attendance->session_id,
                'training_session'
            );
        }

        $this->badgeService->checkAndAwardBadges($athlete->id);
    }

    public function processGoalAchieved(Athlete $athlete, Goal $goal): void
    {
        $goal->update(['status' => 'achieved']);

        WalletTransaction::firstOrCreate(
            [
                'goal_id' => $goal->id,
                'athlete_id' => $athlete->id,
            ],
            [
                'amount' => $goal->reward_value,
                'status' => 'pending',
            ]
        );

        $this->xpService->credit($athlete->id, 150, 'goal_achieved', $goal->id, 'goal');
        $this->badgeService->checkAndAwardBadges($athlete->id);

        $this->notificationService->notifyAthleteAndParents(
            $athlete,
            'goal_achieved',
            'Meta atingida',
            'Uma meta foi concluida e esta pendente de liberacao na carteira.',
            'GoalDetail',
            ['goal_id' => $goal->id, 'athlete_id' => $athlete->id],
            ['status' => 'achieved', 'reward_value' => $goal->reward_value]
        );

        $schoolId = $athlete->user?->school_id;
        if ($schoolId) {
            $this->notificationService->notifySchoolRoles(
                $schoolId,
                ['coach', 'admin', 'super_admin'],
                'goal_achieved',
                'Meta atingida',
                'Atleta concluiu uma meta e aguarda liberacao de recompensa.',
                'GoalDetail',
                ['goal_id' => $goal->id, 'athlete_id' => $athlete->id],
                ['status' => 'achieved']
            );
        }
    }
}
