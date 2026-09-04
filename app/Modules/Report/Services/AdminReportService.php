<?php

namespace App\Modules\Report\Services;

use App\Models\User;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Models\XpTransaction;
use App\Modules\Goal\Models\Goal;
use App\Modules\Training\Models\Attendance;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AdminReportService
{
    public function buildOverview(User $user, array $filters): array
    {
        $normalizedFilters = $this->normalizeFilters($user, $filters);

        $athleteIds = $this->baseAthleteQuery($normalizedFilters)
            ->pluck('athletes.id')
            ->values();

        if ($athleteIds->isEmpty()) {
            return [
                'filters' => $this->filtersForPayload($normalizedFilters),
                'summary' => [
                    'athletes_count' => 0,
                    'report_cards_count' => 0,
                    'attendance_total' => 0,
                    'attendance_present' => 0,
                    'attendance_rate' => 0.0,
                    'avg_academic_score' => 0.0,
                    'xp_total' => 0,
                ],
                'athletes' => [],
                'academic_evolution' => [],
                'xp_evolution' => [],
            ];
        }

        $reportCardsQuery = ReportCard::query()
            ->whereIn('athlete_id', $athleteIds);

        $this->applyReportCardFilters($reportCardsQuery, $normalizedFilters);

        $attendanceQuery = Attendance::query()
            ->join('training_sessions', 'training_sessions.id', '=', 'attendance.session_id')
            ->whereIn('attendance.athlete_id', $athleteIds);

        $this->applyAttendanceFilters($attendanceQuery, $normalizedFilters);

        $xpQuery = XpTransaction::query()
            ->whereIn('athlete_id', $athleteIds);

        $this->applyCreatedAtFilters($xpQuery, $normalizedFilters);

        $attendanceTotal = (clone $attendanceQuery)->count();
        $attendancePresent = (clone $attendanceQuery)->where('attendance.present', true)->count();
        $attendanceRate = $attendanceTotal > 0
            ? round(($attendancePresent / $attendanceTotal) * 100, 2)
            : 0.0;

        $avgAcademicScore = (float) ((clone $reportCardsQuery)->avg('avg_grade') ?? 0);
        $xpTotal = (int) ((clone $xpQuery)->sum('amount') ?? 0);

        $athletes = Athlete::query()
            ->join('users', 'users.id', '=', 'athletes.user_id')
            ->whereIn('athletes.id', $athleteIds)
            ->orderBy('users.name')
            ->get([
                'athletes.id',
                'users.name',
                'users.email',
                'users.school_id',
                'athletes.level',
                'athletes.xp_total',
            ])
            ->map(fn ($athlete) => [
                'athlete_id' => $athlete->id,
                'name' => $athlete->name,
                'email' => $athlete->email,
                'school_id' => $athlete->school_id,
                'level' => $athlete->level,
                'xp_total' => (int) $athlete->xp_total,
            ])
            ->values();

        $academicEvolution = (clone $reportCardsQuery)
            ->select([
                'year',
                'period',
                DB::raw('AVG(avg_grade) as avg_grade'),
                DB::raw('COUNT(*) as samples'),
            ])
            ->groupBy('year', 'period')
            ->orderBy('year')
            ->orderBy('period')
            ->get()
            ->map(fn ($row) => [
                'year' => (int) $row->year,
                'period' => $row->period,
                'avg_grade' => round((float) $row->avg_grade, 2),
                'samples' => (int) $row->samples,
            ])
            ->values();

        $xpEvolution = (clone $xpQuery)
            ->select([
                DB::raw("DATE(created_at) as date"),
                DB::raw('SUM(amount) as xp_total'),
            ])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy(DB::raw('DATE(created_at)'))
            ->get()
            ->map(fn ($row) => [
                'date' => $row->date,
                'xp_total' => (int) $row->xp_total,
            ])
            ->values();

        return [
            'filters' => $this->filtersForPayload($normalizedFilters),
            'summary' => [
                'athletes_count' => $athleteIds->count(),
                'report_cards_count' => (clone $reportCardsQuery)->count(),
                'attendance_total' => $attendanceTotal,
                'attendance_present' => $attendancePresent,
                'attendance_rate' => $attendanceRate,
                'avg_academic_score' => round($avgAcademicScore, 2),
                'xp_total' => $xpTotal,
            ],
            'athletes' => $athletes,
            'academic_evolution' => $academicEvolution,
            'xp_evolution' => $xpEvolution,
        ];
    }

    public function buildIndividual(User $user, Athlete $athlete, array $filters): array
    {
        $normalizedFilters = $this->normalizeFilters($user, $filters);
        $athlete->loadMissing('user');

        if (! $athlete->user) {
            abort(404);
        }

        if ($normalizedFilters['school_id'] !== null && (int) $athlete->user->school_id !== (int) $normalizedFilters['school_id']) {
            abort(404);
        }

        $reportCardsQuery = ReportCard::query()
            ->where('athlete_id', $athlete->id);

        $this->applyReportCardFilters($reportCardsQuery, $normalizedFilters);

        $goalsQuery = Goal::query()
            ->where('athlete_id', $athlete->id);

        $this->applyCreatedAtFilters($goalsQuery, $normalizedFilters);

        $attendanceQuery = Attendance::query()
            ->where('athlete_id', $athlete->id)
            ->whereHas('session', function (Builder $query) use ($normalizedFilters): void {
                if ($normalizedFilters['school_id'] !== null) {
                    $query->where('school_id', $normalizedFilters['school_id']);
                }

                if ($normalizedFilters['coach_id'] !== null) {
                    $query->where('coach_id', $normalizedFilters['coach_id']);
                }

                if ($normalizedFilters['date_from'] !== null) {
                    $query->whereDate('date', '>=', $normalizedFilters['date_from']->toDateString());
                }

                if ($normalizedFilters['date_to'] !== null) {
                    $query->whereDate('date', '<=', $normalizedFilters['date_to']->toDateString());
                }
            })
            ->with([
                'session:id,school_id,coach_id,date,time,status',
                'session.coach:id,name,email',
            ])
            ->orderByDesc('created_at');

        $xpQuery = XpTransaction::query()
            ->where('athlete_id', $athlete->id);

        $this->applyCreatedAtFilters($xpQuery, $normalizedFilters);

        $attendanceTotal = (clone $attendanceQuery)->count();
        $attendancePresent = (clone $attendanceQuery)->where('present', true)->count();
        $attendanceRate = $attendanceTotal > 0
            ? round(($attendancePresent / $attendanceTotal) * 100, 2)
            : 0.0;

        $reportCards = (clone $reportCardsQuery)
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get([
                'id',
                'period',
                'year',
                'grades_json',
                'avg_grade',
                'created_at',
            ])
            ->map(fn (ReportCard $reportCard) => [
                'id' => $reportCard->id,
                'period' => $reportCard->period,
                'year' => (int) $reportCard->year,
                'grades' => $reportCard->grades_json,
                'avg_grade' => (float) $reportCard->avg_grade,
                'created_at' => $reportCard->created_at?->toISOString(),
            ])
            ->values();

        $goals = (clone $goalsQuery)
            ->orderByDesc('created_at')
            ->get([
                'id',
                'type',
                'target_value',
                'reward_type',
                'reward_value',
                'deadline',
                'status',
                'created_at',
            ])
            ->map(fn (Goal $goal) => [
                'id' => $goal->id,
                'type' => $goal->type,
                'target_value' => (float) $goal->target_value,
                'reward_type' => $goal->reward_type,
                'reward_value' => $goal->reward_value,
                'deadline' => $goal->deadline,
                'status' => $goal->status,
                'created_at' => $goal->created_at?->toISOString(),
            ])
            ->values();

        $attendanceRecords = (clone $attendanceQuery)
            ->get([
                'id',
                'session_id',
                'present',
                'justified',
                'note',
                'is_highlight',
                'created_at',
            ])
            ->map(fn (Attendance $attendance) => [
                'id' => $attendance->id,
                'session_id' => $attendance->session_id,
                'present' => (bool) $attendance->present,
                'justified' => (bool) $attendance->justified,
                'note' => $attendance->note,
                'is_highlight' => (bool) $attendance->is_highlight,
                'date' => $attendance->session?->date?->format('Y-m-d'),
                'time' => $attendance->session?->time,
                'session_status' => $attendance->session?->status,
                'coach' => $attendance->session?->coach ? [
                    'id' => $attendance->session->coach->id,
                    'name' => $attendance->session->coach->name,
                    'email' => $attendance->session->coach->email,
                ] : null,
                'created_at' => $attendance->created_at?->toISOString(),
            ])
            ->values();

        $xpTransactions = (clone $xpQuery)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get([
                'id',
                'amount',
                'reason',
                'reference_type',
                'reference_id',
                'created_at',
            ])
            ->map(fn (XpTransaction $xpTransaction) => [
                'id' => $xpTransaction->id,
                'amount' => (int) $xpTransaction->amount,
                'reason' => $xpTransaction->reason,
                'reference_type' => $xpTransaction->reference_type,
                'reference_id' => $xpTransaction->reference_id,
                'created_at' => $xpTransaction->created_at?->toISOString(),
            ])
            ->values();

        $badges = $athlete->badges()
            ->orderByDesc('athlete_badges.earned_at')
            ->get([
                'badges.id',
                'badges.name',
                'badges.slug',
                'badges.category',
                'badges.xp_reward',
                'athlete_badges.earned_at',
            ])
            ->map(fn ($badge) => [
                'id' => $badge->id,
                'name' => $badge->name,
                'slug' => $badge->slug,
                'category' => $badge->category,
                'xp_reward' => (int) $badge->xp_reward,
                'earned_at' => $badge->pivot?->earned_at,
            ])
            ->values();

        return [
            'filters' => $this->filtersForPayload($normalizedFilters),
            'athlete' => [
                'id' => $athlete->id,
                'name' => $athlete->user->name,
                'email' => $athlete->user->email,
                'school_id' => $athlete->user->school_id,
                'position' => $athlete->position,
                'level' => (int) $athlete->level,
                'xp_total' => (int) $athlete->xp_total,
            ],
            'report_cards' => $reportCards,
            'goals' => $goals,
            'attendance' => [
                'summary' => [
                    'total' => $attendanceTotal,
                    'present' => $attendancePresent,
                    'rate' => $attendanceRate,
                ],
                'records' => $attendanceRecords,
            ],
            'achievements' => [
                'xp_total_period' => (int) ((clone $xpQuery)->sum('amount') ?? 0),
                'xp_transactions' => $xpTransactions,
                'badges' => $badges,
            ],
        ];
    }

    private function normalizeFilters(User $user, array $filters): array
    {
        $this->assertAdminAccess($user);

        $schoolId = isset($filters['school_id']) ? (int) $filters['school_id'] : null;
        $coachId = isset($filters['coach_id']) ? (int) $filters['coach_id'] : null;
        $period = isset($filters['period']) ? trim((string) $filters['period']) : null;

        return [
            'school_id' => $this->resolveSchoolScope($user, $schoolId),
            'coach_id' => $coachId,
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

    private function resolveSchoolScope(User $user, ?int $requestedSchoolId): ?int
    {
        if ($user->hasRole('super_admin')) {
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

    private function baseAthleteQuery(array $filters): Builder
    {
        $query = Athlete::query()
            ->join('users', 'users.id', '=', 'athletes.user_id')
            ->select('athletes.id');

        if ($filters['school_id'] !== null) {
            $query->where('users.school_id', $filters['school_id']);
        }

        if ($filters['coach_id'] !== null) {
            $query->whereExists(function ($exists) use ($filters): void {
                $exists->select(DB::raw(1))
                    ->from('attendance')
                    ->join('training_sessions', 'training_sessions.id', '=', 'attendance.session_id')
                    ->whereColumn('attendance.athlete_id', 'athletes.id')
                    ->where('training_sessions.coach_id', $filters['coach_id']);

                if ($filters['date_from'] !== null) {
                    $exists->whereDate('training_sessions.date', '>=', $filters['date_from']->toDateString());
                }

                if ($filters['date_to'] !== null) {
                    $exists->whereDate('training_sessions.date', '<=', $filters['date_to']->toDateString());
                }

                if ($filters['school_id'] !== null) {
                    $exists->where('training_sessions.school_id', $filters['school_id']);
                }
            });
        }

        return $query;
    }

    private function applyReportCardFilters(Builder $query, array $filters): void
    {
        if ($filters['period'] !== null) {
            $query->where('period', $filters['period']);
        }

        $this->applyCreatedAtFilters($query, $filters);
    }

    private function applyAttendanceFilters(Builder $query, array $filters): void
    {
        if ($filters['school_id'] !== null) {
            $query->where('training_sessions.school_id', $filters['school_id']);
        }

        if ($filters['coach_id'] !== null) {
            $query->where('training_sessions.coach_id', $filters['coach_id']);
        }

        if ($filters['date_from'] !== null) {
            $query->whereDate('training_sessions.date', '>=', $filters['date_from']->toDateString());
        }

        if ($filters['date_to'] !== null) {
            $query->whereDate('training_sessions.date', '<=', $filters['date_to']->toDateString());
        }
    }

    private function applyCreatedAtFilters(Builder $query, array $filters): void
    {
        if ($filters['date_from'] !== null) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== null) {
            $query->where('created_at', '<=', $filters['date_to']);
        }
    }

    private function filtersForPayload(array $filters): array
    {
        return [
            'school_id' => $filters['school_id'],
            'coach_id' => $filters['coach_id'],
            'period' => $filters['period'],
            'date_from' => $filters['date_from']?->toDateString(),
            'date_to' => $filters['date_to']?->toDateString(),
        ];
    }
}
