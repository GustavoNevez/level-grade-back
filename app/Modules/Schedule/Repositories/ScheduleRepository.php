<?php

namespace App\Modules\Schedule\Repositories;

use App\Models\User;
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

    public function paginateForActor(User $actor, int $perPage = 15, ?int $schoolId = null): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->with(['user', 'slots'])
            ->latest();

        if ($actor->hasRole('super_admin')) {
            if ($schoolId !== null) {
                $query->whereHas('user', fn ($users) => $users->where('school_id', $schoolId));
            }

            return $query->paginate($perPage);
        }

        if ($actor->hasRole('admin')) {
            return $query
                ->whereHas('user', fn ($users) => $users->where('school_id', $actor->school_id))
                ->paginate($perPage);
        }

        return $query
            ->where('user_id', $actor->id)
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
