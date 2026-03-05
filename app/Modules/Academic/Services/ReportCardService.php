<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\ReportCard;
use App\Modules\Academic\Repositories\ReportCardRepository;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Athlete\Repositories\AthleteAttributeRepository;

class ReportCardService
{
    public function __construct(
        private readonly ReportCardRepository $reportCardRepository,
        private readonly AthleteAttributeRepository $athleteAttributeRepository
    ) {}

    public function createReportCard(array $data): ReportCard
    {
        $grades = $data['grades_json'];
        $avgGrade = is_array($grades) && ! empty($grades)
            ? round(array_sum($grades) / count($grades), 2)
            : 0;

        $data['avg_grade'] = $avgGrade;

        $reportCard = $this->reportCardRepository->create($data);

        $athlete = Athlete::findOrFail($data['athlete_id']);
        $this->athleteAttributeRepository->updateOrCreate($athlete->id, [
            'academic_score' => $avgGrade,
        ]);

        app(\App\Modules\Gamification\Services\GamificationService::class)->processReportCard($athlete, $reportCard);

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
}
