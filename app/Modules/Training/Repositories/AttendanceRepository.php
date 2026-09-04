<?php

namespace App\Modules\Training\Repositories;

use App\Modules\Training\Models\Attendance;

class AttendanceRepository
{
    public function __construct(
        private readonly Attendance $model
    ) {}

    public function create(array $data): Attendance
    {
        return $this->model->newQuery()->create($data);
    }

    public function findBySessionAndAthlete(int $sessionId, int $athleteId): ?Attendance
    {
        return $this->model->newQuery()
            ->where('session_id', $sessionId)
            ->where('athlete_id', $athleteId)
            ->first();
    }

    public function updateOrCreateForSession(int $sessionId, int $athleteId, array $data): Attendance
    {
        return $this->model->newQuery()->updateOrCreate(
            [
                'session_id' => $sessionId,
                'athlete_id' => $athleteId,
            ],
            $data
        );
    }

    public function getBySessionId(int $sessionId)
    {
        return $this->model->newQuery()
            ->where('session_id', $sessionId)
            ->with('athlete')
            ->get();
    }
}
