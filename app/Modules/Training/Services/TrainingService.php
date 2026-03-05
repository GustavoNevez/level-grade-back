<?php

namespace App\Modules\Training\Services;

use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Repositories\AttendanceRepository;
use App\Modules\Training\Repositories\TrainingSessionRepository;

class TrainingService
{
    public function __construct(
        private readonly TrainingSessionRepository $sessionRepository,
        private readonly AttendanceRepository $attendanceRepository
    ) {}

    public function createSession(array $data): TrainingSession
    {
        return $this->sessionRepository->create($data);
    }

    public function getUpcomingAndRecent(int $schoolId): \Illuminate\Database\Eloquent\Collection
    {
        return $this->sessionRepository->getUpcomingAndRecentBySchoolId($schoolId);
    }

    public function findSession(int $id): TrainingSession
    {
        return $this->sessionRepository->findOrFail($id);
    }

    public function recordAttendance(int $sessionId, array $attendances): void
    {
        $gamificationService = app(\App\Modules\Gamification\Services\GamificationService::class);

        foreach ($attendances as $attendanceData) {
            $attendance = $this->attendanceRepository->updateOrCreateForSession(
                $sessionId,
                $attendanceData['athlete_id'],
                [
                    'present' => $attendanceData['present'] ?? false,
                    'justified' => $attendanceData['justified'] ?? false,
                    'note' => $attendanceData['note'] ?? null,
                    'is_highlight' => $attendanceData['is_highlight'] ?? false,
                ]
            );

            $athlete = \App\Modules\Athlete\Models\Athlete::find($attendanceData['athlete_id']);
            if ($athlete) {
                $gamificationService->processAttendance($athlete, $attendance);
            }

            if (($attendanceData['present'] ?? false) === false && ($attendanceData['justified'] ?? false) === false) {
                $attrs = \App\Modules\Athlete\Models\AthleteAttribute::firstOrCreate(
                    ['athlete_id' => $attendanceData['athlete_id']],
                    ['discipline' => 100]
                );
                $attrs->update(['discipline' => max(0, $attrs->discipline - 5)]);
            }
        }
    }
}
