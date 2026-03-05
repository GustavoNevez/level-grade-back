<?php

namespace App\Modules\Schedule\Repositories;

use App\Modules\Schedule\Models\ScheduleSlot;
use Illuminate\Database\Eloquent\Collection;

class ScheduleSlotRepository
{
    public function __construct(
        private readonly ScheduleSlot $model
    ) {}

    public function getByScheduleId(int $scheduleId): Collection
    {
        return $this->model->newQuery()
            ->where('schedule_id', $scheduleId)
            ->orderBy('start_time')
            ->get();
    }

    public function getAvailableByScheduleId(int $scheduleId): Collection
    {
        return $this->model->newQuery()
            ->where('schedule_id', $scheduleId)
            ->where('is_available', true)
            ->orderBy('start_time')
            ->get();
    }

    public function create(array $data): ScheduleSlot
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(ScheduleSlot $slot, array $data): bool
    {
        return $slot->update($data);
    }
}
