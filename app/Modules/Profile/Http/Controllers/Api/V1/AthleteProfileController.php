<?php

namespace App\Modules\Profile\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Models\Badge;
use App\Modules\Gamification\Models\XpTransaction;
use App\Modules\Goal\Models\Goal;
use App\Modules\Training\Models\Attendance;
use App\Modules\Training\Models\TrainingSession;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class AthleteProfileController extends Controller
{
    private const LEVEL_THRESHOLDS = [
        1 => 0,
        2 => 500,
        3 => 1200,
        4 => 2500,
        5 => 5000,
    ];

    public function dashboard(): JsonResponse
    {
        $athlete = $this->resolveAthlete();
        $nextTraining = $this->athleteTrainingSessionsQuery($athlete)
            ->where('status', 'scheduled')
            ->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->orderBy('time')
            ->first();

        $latestAchievement = $athlete->xpTransactions()
            ->where('amount', '>', 0)
            ->latest()
            ->first();

        $goalAlert = Goal::query()
            ->where('athlete_id', $athlete->id)
            ->where('status', 'active')
            ->orderBy('deadline')
            ->first();

        $goalAlertPayload = null;
        if ($goalAlert) {
            $deadline = $goalAlert->deadline ? now()->diffInDays(Carbon::parse($goalAlert->deadline), false) : null;
            $goalAlertPayload = [
                'goal_id' => $goalAlert->id,
                'deadline' => $goalAlert->deadline,
                'status' => $deadline !== null && $deadline < 0 ? 'overdue' : 'active',
            ];
        }

        return response()->json([
            'xp_total' => $athlete->xp_total,
            'level' => $athlete->level,
            'next_training' => $nextTraining,
            'latest_achievement' => $latestAchievement,
            'goal_alert' => $goalAlertPayload,
        ]);
    }

    public function profile(): JsonResponse
    {
        $athlete = $this->resolveAthlete();
        $athlete->load(['user', 'attributes']);

        $attendanceSummary = [
            'present' => $athlete->attendance()->where('present', true)->count(),
            'absent' => $athlete->attendance()->where('present', false)->where('justified', false)->count(),
            'justified' => $athlete->attendance()->where('justified', true)->count(),
        ];

        $stats = [
            'attendance' => $attendanceSummary,
            'goals_achieved' => $athlete->goals()->where('status', 'achieved')->count(),
            'latest_avg_grade' => $athlete->reportCards()->latest('year')->latest('id')->value('avg_grade'),
        ];

        return response()->json([
            'id' => $athlete->id,
            'name' => $athlete->user?->name,
            'email' => $athlete->user?->email,
            'dob' => $athlete->dob,
            'position' => $athlete->position,
            'level' => $athlete->level,
            'xp_total' => $athlete->xp_total,
            'attributes' => $athlete->attributes,
            'stats' => $stats,
        ]);
    }

    public function achievements(): JsonResponse
    {
        $athlete = $this->resolveAthlete();
        $perPage = min(max((int) request()->query('per_page', 15), 1), 50);

        $xpHistory = $athlete->xpTransactions()
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $unlockedBadges = $athlete->badges()->withPivot('earned_at')->get();
        $unlockedBadgeIds = $unlockedBadges->pluck('id')->all();

        $lockedBadges = Badge::query()
            ->when(! empty($unlockedBadgeIds), fn ($query) => $query->whereNotIn('id', $unlockedBadgeIds))
            ->get();

        return response()->json([
            'xp_history' => $xpHistory,
            'badges' => [
                'unlocked' => $unlockedBadges->values(),
                'locked' => $lockedBadges->values(),
                'summary' => [
                    'unlocked_count' => $unlockedBadges->count(),
                    'locked_count' => $lockedBadges->count(),
                ],
            ],
        ]);
    }

    public function badgeDetail(Badge $badge): JsonResponse
    {
        $athlete = $this->resolveAthlete();
        $earnedBadge = $athlete->badges()->where('badges.id', $badge->id)->first();

        return response()->json([
            'badge' => $badge,
            'unlocked' => (bool) $earnedBadge,
            'earned_at' => $earnedBadge?->pivot?->earned_at,
        ]);
    }

    public function evolution(): JsonResponse
    {
        $athlete = $this->resolveAthlete();
        $startDate = now()->subMonths(5)->startOfMonth();
        $transactions = XpTransaction::query()
            ->where('athlete_id', $athlete->id)
            ->where('created_at', '>=', $startDate)
            ->orderBy('created_at')
            ->get();

        $byMonth = $transactions
            ->groupBy(fn (XpTransaction $transaction) => $transaction->created_at->format('Y-m'))
            ->map(fn ($group) => (int) $group->sum('amount'));

        $monthlyXp = [];
        $cursor = $startDate->copy();
        $cumulative = 0;
        for ($i = 0; $i < 6; $i++) {
            $monthKey = $cursor->format('Y-m');
            $monthAmount = (int) data_get($byMonth, $monthKey, 0);
            $cumulative += $monthAmount;
            $monthlyXp[] = [
                'month' => $monthKey,
                'xp_delta' => $monthAmount,
                'cumulative_delta' => $cumulative,
            ];
            $cursor->addMonth();
        }

        $currentLevel = (int) $athlete->level;
        $currentThreshold = self::LEVEL_THRESHOLDS[$currentLevel] ?? 0;
        $nextThreshold = self::LEVEL_THRESHOLDS[$currentLevel + 1] ?? null;
        $progressPercent = $nextThreshold
            ? (int) round((($athlete->xp_total - $currentThreshold) / max($nextThreshold - $currentThreshold, 1)) * 100)
            : 100;

        return response()->json([
            'xp_total' => $athlete->xp_total,
            'level' => $currentLevel,
            'next_level_xp' => $nextThreshold,
            'progress_percent' => max(0, min(100, $progressPercent)),
            'monthly_xp' => $monthlyXp,
        ]);
    }

    public function trainings(): JsonResponse
    {
        $athlete = $this->resolveAthlete();
        $scope = (string) request()->query('scope', 'all');
        $perPage = min(max((int) request()->query('per_page', 15), 1), 50);
        $today = now()->toDateString();

        $trainings = $this->athleteTrainingSessionsQuery($athlete)
            ->when($scope === 'future', fn ($query) => $query->whereDate('date', '>=', $today))
            ->when($scope === 'past', fn ($query) => $query->whereDate('date', '<', $today))
            ->with([
                'coach',
                'attendances' => fn ($query) => $query->where('athlete_id', $athlete->id),
            ])
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->paginate($perPage);

        $trainings->setCollection(
            $trainings->getCollection()->map(function (TrainingSession $session) {
                $attendance = $session->attendances->first();

                return [
                    'id' => $session->id,
                    'date' => $session->date,
                    'time' => $session->time,
                    'location' => $session->location,
                    'status' => $session->status,
                    'coach' => $session->coach,
                    'attendance_status' => $this->attendanceStatus($attendance),
                    'is_highlight' => (bool) ($attendance?->is_highlight ?? false),
                ];
            })
        );

        return response()->json($trainings);
    }

    public function trainingDetail(TrainingSession $trainingSession): JsonResponse
    {
        $athlete = $this->resolveAthlete();
        if (! $this->athleteTrainingSessionsQuery($athlete)->whereKey($trainingSession->id)->exists()) {
            abort(404);
        }

        $trainingSession->load([
            'coach',
            'attendances' => fn ($query) => $query->where('athlete_id', $athlete->id),
        ]);

        $attendance = $trainingSession->attendances->first();

        return response()->json([
            'id' => $trainingSession->id,
            'date' => $trainingSession->date,
            'time' => $trainingSession->time,
            'location' => $trainingSession->location,
            'notes' => $trainingSession->notes,
            'status' => $trainingSession->status,
            'coach' => $trainingSession->coach,
            'attendance_status' => $this->attendanceStatus($attendance),
            'attendance_note' => $attendance?->note,
            'is_highlight' => (bool) ($attendance?->is_highlight ?? false),
        ]);
    }

    private function resolveAthlete(): Athlete
    {
        $user = request()->user();
        if (! $user->hasRole('athlete')) {
            abort(403);
        }

        $athlete = $user->athlete;
        if (! $athlete) {
            abort(404);
        }

        $athlete->loadMissing('user');

        return $athlete;
    }

    private function attendanceStatus(?Attendance $attendance): string
    {
        if (! $attendance) {
            return 'pending';
        }

        if ($attendance->present) {
            return 'present';
        }

        if ($attendance->justified) {
            return 'justified';
        }

        return 'absent';
    }

    private function athleteTrainingSessionsQuery(Athlete $athlete): Builder
    {
        $schoolId = (int) ($athlete->user?->school_id ?? 0);

        return TrainingSession::query()
            ->where('school_id', $schoolId)
            ->whereHas('attendances', fn (Builder $query) => $query->where('athlete_id', $athlete->id));
    }
}
