<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\ReportCard;
use App\Modules\Academic\Repositories\ReportCardRepository;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Athlete\Repositories\AthleteAttributeRepository;
use App\Modules\Gamification\Models\XpTransaction;
use App\Modules\Gamification\Services\GamificationService;
use App\Modules\Gamification\Services\XpService;
use App\Modules\Notification\Services\NotificationService;

class ReportCardService
{
    public function __construct(
        private readonly ReportCardRepository $reportCardRepository,
        private readonly AthleteAttributeRepository $athleteAttributeRepository,
        private readonly GamificationService $gamificationService,
        private readonly XpService $xpService,
        private readonly NotificationService $notificationService
    ) {}

    public function createReportCard(array $data): ReportCard
    {
        $data['avg_grade'] = $this->calculateAvgGrade($data['grades_json'] ?? []);

        $reportCard = $this->reportCardRepository->create($data);
        $athlete = Athlete::findOrFail($data['athlete_id']);
        $this->refreshAcademicScore($athlete->id);
        $this->gamificationService->processReportCard($athlete, $reportCard);

        if ($reportCard->avg_grade < 6) {
            $this->dispatchAcademicAlert($athlete, $reportCard);
        }

        return $reportCard;
    }

    public function getByAthleteId(int $athleteId)
    {
        return $this->reportCardRepository->getByAthleteId($athleteId);
    }

    public function find(int $id): ReportCard
    {
        return $this->reportCardRepository->findOrFail($id);
    }

    public function updateReportCard(ReportCard $reportCard, array $data): ReportCard
    {
        if (array_key_exists('grades_json', $data)) {
            $data['avg_grade'] = $this->calculateAvgGrade($data['grades_json']);
        }

        $updatedReportCard = $this->reportCardRepository->update($reportCard->id, $data);
        $athlete = $updatedReportCard->athlete()->firstOrFail();

        $this->neutralizeReportCardXp($athlete->id, $updatedReportCard->id);
        $this->gamificationService->processReportCard($athlete, $updatedReportCard);
        $this->refreshAcademicScore($athlete->id);

        if ($updatedReportCard->avg_grade < 6) {
            $this->dispatchAcademicAlert($athlete, $updatedReportCard);
        }

        return $updatedReportCard;
    }

    public function deleteReportCard(ReportCard $reportCard): void
    {
        $athleteId = $reportCard->athlete_id;

        $this->neutralizeReportCardXp($athleteId, $reportCard->id);
        $this->reportCardRepository->delete($reportCard->id);
        $this->refreshAcademicScore($athleteId);
    }

    private function calculateAvgGrade(array $grades): float
    {
        if (empty($grades)) {
            return 0.0;
        }

        return round(array_sum($grades) / count($grades), 2);
    }

    private function refreshAcademicScore(int $athleteId): void
    {
        $latestReportCard = $this->reportCardRepository->getLatestByAthleteId($athleteId);
        $academicScore = $latestReportCard?->avg_grade ?? 0;

        $this->athleteAttributeRepository->updateOrCreate($athleteId, [
            'academic_score' => $academicScore,
        ]);
    }

    private function neutralizeReportCardXp(int $athleteId, int $reportCardId): void
    {
        $netXp = (int) XpTransaction::query()
            ->where('athlete_id', $athleteId)
            ->where('reference_type', 'report_card')
            ->where('reference_id', $reportCardId)
            ->sum('amount');

        if ($netXp > 0) {
            $this->xpService->debit($athleteId, $netXp, 'report_card_reversal', $reportCardId, 'report_card');
        }
    }

    private function dispatchAcademicAlert(Athlete $athlete, ReportCard $reportCard): void
    {
        $this->notificationService->notifyAthleteAndParents(
            $athlete,
            'academic_alert',
            'Alerta academico',
            'Boletim abaixo da meta academica.',
            'ReportCardDetail',
            ['athlete_id' => $athlete->id, 'report_card_id' => $reportCard->id],
            ['avg_grade' => $reportCard->avg_grade]
        );

        $schoolId = $athlete->user?->school_id;
        if ($schoolId) {
            $this->notificationService->notifySchoolRoles(
                $schoolId,
                ['coach', 'admin', 'super_admin'],
                'academic_alert',
                'Alerta academico',
                'Atleta com media abaixo da meta academica.',
                'ReportCardDetail',
                ['athlete_id' => $athlete->id, 'report_card_id' => $reportCard->id],
                ['avg_grade' => $reportCard->avg_grade]
            );
        }
    }
}
