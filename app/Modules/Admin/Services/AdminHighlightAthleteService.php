<?php

namespace App\Modules\Admin\Services;

use App\Models\User;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Training\Models\Attendance;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class AdminHighlightAthleteService
{
    public function resolve(User $user, array $filters): array
    {
        $normalizedFilters = $this->normalizeFilters($user, $filters);

        $query = Attendance::query()
            ->with([
                'athlete.user:id,name,email,school_id',
                'session:id,school_id,coach_id,date,time,status',
                'session.coach:id,name,email',
            ])
            ->where('is_highlight', true)
            ->whereHas('athlete.user', function (Builder $query) use ($normalizedFilters): void {
                $query->where('school_id', $normalizedFilters['school_id']);
            })
            ->whereHas('session', function (Builder $query) use ($normalizedFilters): void {
                $query->where('school_id', $normalizedFilters['school_id']);

                if ($normalizedFilters['coach_id'] !== null) {
                    $query->where('coach_id', $normalizedFilters['coach_id']);
                }

                if ($normalizedFilters['date_from'] !== null) {
                    $query->whereDate('date', '>=', $normalizedFilters['date_from']->toDateString());
                }

                if ($normalizedFilters['date_to'] !== null) {
                    $query->whereDate('date', '<=', $normalizedFilters['date_to']->toDateString());
                }
            });

        if ($normalizedFilters['athlete_id'] !== null) {
            $query->where('athlete_id', $normalizedFilters['athlete_id']);
        }

        if ($normalizedFilters['period'] !== null) {
            $query->whereHas('athlete.reportCards', function (Builder $query) use ($normalizedFilters): void {
                $query->where('period', $normalizedFilters['period']);
            });
        }

        $attendance = $query
            ->join('training_sessions', 'training_sessions.id', '=', 'attendance.session_id')
            ->orderByDesc('training_sessions.date')
            ->orderByDesc('training_sessions.time')
            ->orderByDesc('attendance.id')
            ->select('attendance.*')
            ->first();

        if (! $attendance) {
            return [
                'filters' => $this->filtersForPayload($normalizedFilters),
                'highlight' => null,
            ];
        }

        $athlete = $attendance->athlete;
        $athleteUser = $athlete?->user;
        $session = $attendance->session;
        $coach = $session?->coach;
        $reportCard = $this->resolveReportCardContext($attendance, $normalizedFilters['period']);

        return [
            'filters' => $this->filtersForPayload($normalizedFilters),
            'highlight' => [
                'attendance_id' => $attendance->id,
                'note' => $attendance->note,
                'selected_at' => $attendance->created_at?->toISOString(),
                'athlete' => $athlete && $athleteUser ? [
                    'id' => $athlete->id,
                    'name' => $athleteUser->name,
                    'email' => $athleteUser->email,
                    'school_id' => $athleteUser->school_id,
                    'position' => $athlete->position,
                    'level' => (int) $athlete->level,
                    'xp_total' => (int) $athlete->xp_total,
                ] : null,
                'session' => $session ? [
                    'id' => $session->id,
                    'date' => $session->date?->format('Y-m-d'),
                    'time' => $session->time,
                    'status' => $session->status,
                    'coach' => $coach ? [
                        'id' => $coach->id,
                        'name' => $coach->name,
                        'email' => $coach->email,
                    ] : null,
                ] : null,
                'report_card' => $reportCard ? [
                    'id' => $reportCard->id,
                    'period' => $reportCard->period,
                    'year' => (int) $reportCard->year,
                    'avg_grade' => (float) $reportCard->avg_grade,
                    'created_at' => $reportCard->created_at?->toISOString(),
                ] : null,
            ],
        ];
    }

    private function resolveReportCardContext(Attendance $attendance, ?string $period): ?ReportCard
    {
        $query = $attendance->athlete?->reportCards();
        if (! $query) {
            return null;
        }

        if ($period !== null) {
            $query->where('period', $period);
        }

        return $query
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->first(['id', 'period', 'year', 'avg_grade', 'created_at']);
    }

    private function normalizeFilters(User $user, array $filters): array
    {
        $this->assertAdminAccess($user);

        $requestedSchoolId = isset($filters['school_id']) ? (int) $filters['school_id'] : null;
        $period = isset($filters['period']) ? trim((string) $filters['period']) : null;

        return [
            'school_id' => $this->resolveSchoolScope($user, $requestedSchoolId),
            'coach_id' => isset($filters['coach_id']) ? (int) $filters['coach_id'] : null,
            'athlete_id' => isset($filters['athlete_id']) ? (int) $filters['athlete_id'] : null,
            'period' => $period !== '' ? $period : null,
            'date_from' => isset($filters['date_from'])
                ? CarbonImmutable::parse((string) $filters['date_from'])->startOfDay()
                : null,
            'date_to' => isset($filters['date_to'])
                ? CarbonImmutable::parse((string) $filters['date_to'])->endOfDay()
                : null,
        ];
    }

    private function assertAdminAccess(User $user): void
    {
        if (! $user->hasRole(['admin', 'super_admin'])) {
            abort(403);
        }
    }

    private function resolveSchoolScope(User $user, ?int $requestedSchoolId): int
    {
        if ($user->hasRole('super_admin')) {
            if ($requestedSchoolId === null) {
                abort(422, 'school_id is required for super admin operations.');
            }

            return $requestedSchoolId;
        }

        if ($user->school_id === null) {
            abort(422, 'Admin user does not have a school scope configured.');
        }

        if ($requestedSchoolId !== null && $requestedSchoolId !== (int) $user->school_id) {
            abort(403);
        }

        return (int) $user->school_id;
    }

    private function filtersForPayload(array $filters): array
    {
        return [
            'school_id' => $filters['school_id'],
            'coach_id' => $filters['coach_id'],
            'athlete_id' => $filters['athlete_id'],
            'period' => $filters['period'],
            'date_from' => $filters['date_from']?->toDateString(),
            'date_to' => $filters['date_to']?->toDateString(),
        ];
    }
}
