<?php

namespace App\Modules\Athlete\Services;

use App\Models\User;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Athlete\Models\AthleteAttribute;
use App\Modules\Athlete\Repositories\AthleteAttributeRepository;
use App\Modules\Athlete\Repositories\AthleteRepository;

class AthleteService
{
    public function __construct(
        private readonly AthleteRepository $athleteRepository,
        private readonly AthleteAttributeRepository $athleteAttributeRepository
    ) {}

    public function getAthlete(int $id): Athlete
    {
        return $this->athleteRepository->findOrFail($id);
    }

    public function updateAthlete(int $id, array $data): Athlete
    {
        $this->athleteRepository->update($id, $data);

        return $this->athleteRepository->findOrFail($id);
    }

    public function getAttributes(int $athleteId): ?AthleteAttribute
    {
        return $this->athleteAttributeRepository->findByAthleteId($athleteId);
    }

    public function updateAttributes(int $athleteId, array $data): AthleteAttribute
    {
        return $this->athleteAttributeRepository->updateOrCreate($athleteId, $data);
    }
}
