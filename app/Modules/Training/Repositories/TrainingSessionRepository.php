<?php

namespace App\Modules\Training\Repositories;

use App\Modules\Training\Models\TrainingSession;
use Illuminate\Database\Eloquent\Collection;

class TrainingSessionRepository
{
    public function __construct(
        private readonly TrainingSession $model
    ) {}

    public function find(int $id): ?TrainingSession
    {
        return $this->model->newQuery()->find($id);
    }

    public function findOrFail(int $id): TrainingSession
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function getUpcomingAndRecentBySchoolId(int $schoolId, int $limit = 20): Collection
    {
        return $this->model->newQuery()
            ->where('school_id', $schoolId)
            ->with(['coach', 'attendances'])
            ->orderBy('date')
            ->orderBy('time')
            ->limit($limit)
            ->get();
    }

    public function create(array $data): TrainingSession
    {
        return $this->model->newQuery()->create($data);
    }
}
