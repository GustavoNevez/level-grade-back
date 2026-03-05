<?php

namespace App\Modules\Gamification\Services;

use App\Modules\Academic\Models\ReportCard;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Goal\Models\Goal;
use App\Modules\Training\Models\Attendance;

class GamificationService
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly BadgeService $badgeService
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
        $this->xpService->credit($athlete->id, 150, 'goal_achieved', $goal->id, 'goal');
        $this->badgeService->checkAndAwardBadges($athlete->id);
    }
}
