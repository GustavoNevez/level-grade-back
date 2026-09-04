<?php

namespace App\Modules\Training\Services;

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Athlete\Models\AthleteAttribute;
use App\Modules\Gamification\Services\GamificationService;
use App\Modules\Notification\Services\NotificationService;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Repositories\AttendanceRepository;
use App\Modules\Training\Repositories\TrainingSessionRepository;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TrainingService
{
    public function __construct(
        private readonly TrainingSessionRepository $sessionRepository,
        private readonly AttendanceRepository $attendanceRepository,
        private readonly GamificationService $gamificationService,
        private readonly NotificationService $notificationService
    ) {}

    public function createSession(array $data): TrainingSession
    {
        $session = $this->sessionRepository->create($data);

        $this->notificationService->notifySchoolRoles(
            $session->school_id,
            ['admin', 'coach', 'parent', 'athlete', 'super_admin'],
            'training_scheduled',
            'Treino agendado',
            'Novo treino foi agendado para a escola.',
            'TrainingSessionDetail',
            ['session_id' => $session->id],
            ['status' => $session->status, 'date' => (string) $session->date]
        );

        return $session;
    }

    public function listBySchool(int $schoolId, array $filters = [], ?array $athleteIds = null): Collection
    {
        return $this->sessionRepository->getBySchoolId($schoolId, $filters, $athleteIds);
    }

    public function findSession(int $id): TrainingSession
    {
        return $this->sessionRepository->findOrFail($id);
    }

    public function recordAttendance(int $sessionId, array $attendances): void
    {
        $session = $this->findSession($sessionId);
        $sessionStartAt = Carbon::parse($session->date->format('Y-m-d').' '.$session->time);
        $correctionDeadline = $sessionStartAt->copy()->addDay();

        foreach ($attendances as $attendanceData) {
            $existingAttendance = $this->attendanceRepository->findBySessionAndAthlete(
                $sessionId,
                $attendanceData['athlete_id']
            );
            if ($existingAttendance && now()->greaterThan($correctionDeadline)) {
                throw ValidationException::withMessages([
                    'attendances' => ['Correção de presença permitida somente até 24h após o início da sessão.'],
                ]);
            }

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

            $athlete = Athlete::find($attendanceData['athlete_id']);
            if ($athlete) {
                $this->gamificationService->processAttendance($athlete, $attendance);
            }

            if (($attendanceData['present'] ?? false) === false && ($attendanceData['justified'] ?? false) === false) {
                $attrs = AthleteAttribute::firstOrCreate(
                    ['athlete_id' => $attendanceData['athlete_id']],
                    ['discipline' => 100]
                );
                $attrs->update(['discipline' => max(0, $attrs->discipline - 5)]);

                if ($athlete) {
                    $this->notificationService->notifyAthleteAndParents(
                        $athlete,
                        'presence_alert',
                        'Alerta de presenca',
                        'Ausencia nao justificada registrada no treino.',
                        'TrainingSessionDetail',
                        ['session_id' => $sessionId, 'athlete_id' => $athlete->id],
                        ['status' => 'absence_unjustified']
                    );
                }
            }
        }

        if ($session->school_id) {
            $this->notificationService->notifySchoolRoles(
                $session->school_id,
                ['coach', 'admin', 'super_admin'],
                'presence_alert',
                'Atualizacao de presenca',
                'Presencas do treino foram atualizadas.',
                'TrainingSessionDetail',
                ['session_id' => $sessionId],
                ['attendance_count' => count($attendances)]
            );
        }
    }

    public function updateSessionStatus(int $sessionId, string $status): TrainingSession
    {
        $currentSession = $this->sessionRepository->findOrFail($sessionId);
        $sessionStartAt = Carbon::parse($currentSession->date->format('Y-m-d').' '.$currentSession->time);
        if ($status === 'cancelled' && now()->greaterThanOrEqualTo($sessionStartAt)) {
            throw ValidationException::withMessages([
                'status' => ['Cancelamento permitido somente antes do início da sessão.'],
            ]);
        }

        $session = $this->sessionRepository->update($sessionId, ['status' => $status]);
        $type = $status === 'cancelled' ? 'training_cancelled' : 'training_updated';
        $title = $status === 'cancelled' ? 'Treino cancelado' : 'Treino atualizado';
        $body = $status === 'cancelled'
            ? 'Treino foi cancelado.'
            : "Treino atualizado para status {$status}.";

        $this->notificationService->notifySchoolRoles(
            $session->school_id,
            ['admin', 'coach', 'parent', 'athlete', 'super_admin'],
            $type,
            $title,
            $body,
            'TrainingSessionDetail',
            ['session_id' => $session->id],
            ['status' => $status]
        );

        return $session;
    }

    public function updateSession(int $sessionId, array $data): TrainingSession
    {
        return $this->sessionRepository->update($sessionId, $data);
    }
}
