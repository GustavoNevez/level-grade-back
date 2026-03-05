<?php

namespace App\Modules\Goal\Repositories;

use App\Modules\Goal\Models\Goal;
use Illuminate\Database\Eloquent\Collection;

class GoalRepository
{
    public function __construct(
        private readonly Goal $model
    ) {}

    public function getActiveByAthleteId(int $athleteId): Collection
    {
        return $this->model->newQuery()
            ->where('athlete_id', $athleteId)
            ->where('status', 'active')
            ->orderBy('deadline')
            ->get();
    }

    public function find(int $id): ?Goal
    {
        return $this->model->newQuery()->find($id);
    }

    public function findOrFail(int $id): Goal
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function create(array $data): Goal
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(int $id, array $data): bool
    {
        $goal = $this->findOrFail($id);

        return $goal->update($data);
    }
}
