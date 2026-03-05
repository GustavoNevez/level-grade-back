<?php

namespace App\Modules\Athlete\Repositories;

use App\Modules\Athlete\Models\AthleteAttribute;

class AthleteAttributeRepository
{
    public function __construct(
        private readonly AthleteAttribute $model
    ) {}

    public function findByAthleteId(int $athleteId): ?AthleteAttribute
    {
        return $this->model->newQuery()->where('athlete_id', $athleteId)->first();
    }

    public function updateOrCreate(int $athleteId, array $data): AthleteAttribute
    {
        return $this->model->newQuery()->updateOrCreate(
            ['athlete_id' => $athleteId],
            $data
        );
    }
}
