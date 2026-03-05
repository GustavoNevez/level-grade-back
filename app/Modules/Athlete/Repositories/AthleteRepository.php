<?php

namespace App\Modules\Athlete\Repositories;

use App\Modules\Athlete\Models\Athlete;

class AthleteRepository
{
    public function __construct(
        private readonly Athlete $model
    ) {}

    public function find(int $id): ?Athlete
    {
        return $this->model->newQuery()->find($id);
    }

    public function findOrFail(int $id): Athlete
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function findByUserId(int $userId): ?Athlete
    {
        return $this->model->newQuery()->where('user_id', $userId)->first();
    }

    public function update(int $id, array $data): bool
    {
        $athlete = $this->findOrFail($id);

        return $athlete->update($data);
    }
}
