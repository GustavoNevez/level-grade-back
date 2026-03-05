<?php

namespace App\Modules\Schedule\Services;

use App\Modules\Schedule\Models\Schedule;
use App\Modules\Schedule\Repositories\ScheduleRepository;
use App\Modules\Schedule\Repositories\ScheduleSlotRepository;
use Illuminate\Support\Collection;

class ScheduleService
{
    public function __construct(
        private readonly ScheduleRepository $scheduleRepository,
        private readonly ScheduleSlotRepository $slotRepository
    ) {}

    public function createSchedule(array $data, int $userId): Schedule
    {
        $data['user_id'] = $userId;

        return $this->scheduleRepository->create($data);
    }

    public function updateSchedule(Schedule $schedule, array $data): Schedule
    {
        $this->scheduleRepository->update($schedule, $data);

        return $schedule->fresh();
    }

    public function getAvailableSlots(int $scheduleId): Collection
    {
        return $this->slotRepository->getAvailableByScheduleId($scheduleId);
    }

    public function deleteSchedule(Schedule $schedule): bool
    {
        return $this->scheduleRepository->delete($schedule);
    }
}
