<?php

namespace App\Modules\Schedule\Repositories;

use App\Modules\Schedule\Models\Schedule;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ScheduleRepository
{
    public function __construct(
        private readonly Schedule $model
    ) {}

    public function find(int $id): ?Schedule
    {
        return $this->model->newQuery()->find($id);
    }

    public function findOrFail(int $id): Schedule
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with(['user', 'slots'])
            ->latest()
            ->paginate($perPage);
    }

    public function getByUserId(int $userId): Collection
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->with('slots')
            ->latest()
            ->get();
    }

    public function create(array $data): Schedule
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(Schedule $schedule, array $data): bool
    {
        return $schedule->update($data);
    }

    public function delete(Schedule $schedule): bool
    {
        return $schedule->delete();
    }
}
