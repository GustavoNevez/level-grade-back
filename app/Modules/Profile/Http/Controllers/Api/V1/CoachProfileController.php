<?php

namespace App\Modules\Profile\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Models\XpTransaction;
use App\Modules\Training\Models\Attendance;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Http\JsonResponse;

class CoachProfileController extends Controller
{
    public function dashboard(): JsonResponse
    {
        $user = request()->user();
        $this->authorizeCoachAccess();

        if (! $user->school_id) {
            return response()->json([
                'upcoming_trainings' => [],
                'academic_alerts' => [],
                'presence_alerts' => [],
                'latest_achievements' => [],
            ]);
        }

        $upcomingTrainings = TrainingSession::query()
            ->where('school_id', $user->school_id)
            ->where('status', 'scheduled')
            ->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->orderBy('time')
            ->limit(5)
            ->get(['id', 'date', 'time', 'location', 'status']);

        $academicAlerts = ReportCard::query()
            ->where('avg_grade', '<', 6)
            ->whereHas('athlete.user', fn ($query) => $query->where('school_id', $user->school_id))
            ->with(['athlete.user'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (ReportCard $card) => [
                'report_card_id' => $card->id,
                'athlete_id' => $card->athlete_id,
                'athlete_name' => $card->athlete?->user?->name,
                'avg_grade' => $card->avg_grade,
                'period' => $card->period,
                'year' => $card->year,
            ])
            ->values();

        $presenceAlerts = Attendance::query()
            ->where('present', false)
            ->where('justified', false)
            ->whereHas('session', fn ($query) => $query->where('school_id', $user->school_id))
            ->with(['athlete.user', 'session'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Attendance $attendance) => [
                'session_id' => $attendance->session_id,
                'athlete_id' => $attendance->athlete_id,
                'athlete_name' => $attendance->athlete?->user?->name,
                'date' => $attendance->session?->date?->format('Y-m-d'),
                'time' => $attendance->session?->time,
            ])
            ->values();

        $latestAchievements = XpTransaction::query()
            ->whereHas('athlete.user', fn ($query) => $query->where('school_id', $user->school_id))
            ->with(['athlete.user'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (XpTransaction $transaction) => [
                'transaction_id' => $transaction->id,
                'athlete_id' => $transaction->athlete_id,
                'athlete_name' => $transaction->athlete?->user?->name,
                'amount' => $transaction->amount,
                'reason' => $transaction->reason,
                'created_at' => $transaction->created_at?->toISOString(),
            ])
            ->values();

        return response()->json([
            'upcoming_trainings' => $upcomingTrainings,
            'academic_alerts' => $academicAlerts,
            'presence_alerts' => $presenceAlerts,
            'latest_achievements' => $latestAchievements,
        ]);
    }

    public function team(): JsonResponse
    {
        $user = request()->user();
        $this->authorizeCoachAccess();

        $perPage = min(max((int) request()->query('per_page', 15), 1), 50);
        $query = (string) request()->query('q', '');
        $position = (string) request()->query('position', '');

        $athletes = Athlete::query()
            ->whereHas('user', fn ($q) => $q->where('school_id', $user->school_id))
            ->with(['user', 'attributes'])
            ->when(
                $query !== '',
                fn ($q) => $q->whereHas(
                    'user',
                    fn ($userQuery) => $userQuery->where('name', 'like', "%{$query}%")
                )
            )
            ->when($position !== '', fn ($q) => $q->where('position', $position))
            ->orderByDesc('xp_total')
            ->paginate($perPage);

        return response()->json($athletes);
    }

    public function athleteProfile(Athlete $athlete): JsonResponse
    {
        $user = request()->user();
        $this->authorizeCoachAccess();

        if ($athlete->user?->school_id !== $user->school_id) {
            abort(404);
        }

        $athlete->load(['user', 'attributes']);

        $latestReportCard = $athlete->reportCards()->latest('year')->latest('id')->first();
        $activeGoalsCount = $athlete->goals()->where('status', 'active')->count();

        return response()->json([
            'id' => $athlete->id,
            'name' => $athlete->user?->name,
            'email' => $athlete->user?->email,
            'position' => $athlete->position,
            'xp_total' => $athlete->xp_total,
            'level' => $athlete->level,
            'attributes' => $athlete->attributes,
            'latest_report_card_avg' => $latestReportCard?->avg_grade,
            'active_goals_count' => $activeGoalsCount,
        ]);
    }

    private function authorizeCoachAccess(): void
    {
        $user = request()->user();
        if (! $user->hasRole(['coach', 'admin', 'super_admin'])) {
            abort(403);
        }
    }
}
