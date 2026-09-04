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

    public function getBySchoolId(int $schoolId, array $filters = [], ?array $athleteIds = null, int $limit = 50): Collection
    {
        return $this->model->newQuery()
            ->where('school_id', $schoolId)
            ->when(
                isset($filters['status']) && is_string($filters['status']),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->when(
                isset($filters['date_from']) && is_string($filters['date_from']),
                fn ($query) => $query->whereDate('date', '>=', $filters['date_from'])
            )
            ->when(
                isset($filters['date_to']) && is_string($filters['date_to']),
                fn ($query) => $query->whereDate('date', '<=', $filters['date_to'])
            )
            ->when(
                is_array($athleteIds),
                fn ($query) => $query->whereHas('attendances', fn ($attendanceQuery) => $attendanceQuery->whereIn('athlete_id', $athleteIds))
            )
            ->with([
                'coach',
                'attendances' => fn ($query) => is_array($athleteIds)
                    ? $query->whereIn('athlete_id', $athleteIds)
                    : $query,
            ])
            ->orderBy('date')
            ->orderBy('time')
            ->limit($limit)
            ->get();
    }

    public function create(array $data): TrainingSession
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(int $id, array $data): TrainingSession
    {
        $session = $this->findOrFail($id);
        $session->update($data);

        return $session->fresh();
    }
}
