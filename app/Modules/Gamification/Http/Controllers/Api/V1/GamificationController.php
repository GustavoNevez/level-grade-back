<?php

namespace App\Modules\Gamification\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Models\XpTransaction;
use Illuminate\Http\JsonResponse;

class GamificationController extends Controller
{
    public function xpHistory(Athlete $athlete): JsonResponse
    {
        $this->authorize('view', $athlete);

        $transactions = XpTransaction::where('athlete_id', $athlete->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json($transactions);
    }

    public function badges(Athlete $athlete): JsonResponse
    {
        $this->authorize('view', $athlete);

        $badges = $athlete->badges()->withPivot('earned_at')->get();

        return response()->json($badges);
    }

    public function rankings(): JsonResponse
    {
        $user = request()->user();

        if (! $user->school_id) {
            return response()->json(['top' => [], 'my_position' => null]);
        }

        $topAthletes = Athlete::whereHas('user', fn ($q) => $q->where('school_id', $user->school_id))
            ->with('user')
            ->orderByDesc('xp_total')
            ->limit(10)
            ->get();

        $allAthletes = Athlete::whereHas('user', fn ($q) => $q->where('school_id', $user->school_id))
            ->orderByDesc('xp_total')
            ->get();

        $myAthlete = $user->athlete;
        $myPosition = null;
        if ($myAthlete) {
            $position = $allAthletes->search(fn ($a) => $a->id === $myAthlete->id);
            $myPosition = $position !== false ? $position + 1 : null;
        }

        return response()->json([
            'top' => $topAthletes,
            'my_position' => $myPosition,
        ]);
    }
}
