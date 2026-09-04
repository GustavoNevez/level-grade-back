<?php

namespace App\Modules\Goal\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Goal\Http\Requests\CreateGoalRequest;
use App\Modules\Goal\Http\Requests\ReleaseGoalRequest;
use App\Modules\Goal\Http\Requests\UpdateGoalRequest;
use App\Modules\Goal\Models\WalletTransaction;
use App\Modules\Goal\Models\Goal;
use App\Modules\Goal\Services\GoalService;
use Illuminate\Http\JsonResponse;

class GoalController extends Controller
{
    public function __construct(
        private readonly GoalService $goalService
    ) {}

    public function index(): JsonResponse
    {
        $user = request()->user();
        $status = request()->query('status');
        $athleteIds = $this->resolveAccessibleAthleteIds($user);

        $this->authorize('viewAny', Goal::class);

        $goals = $this->goalService->getGoalsByAthleteIds($athleteIds, is_string($status) ? $status : null);

        return response()->json($goals);
    }

    public function store(CreateGoalRequest $request): JsonResponse
    {
        $this->authorize('create', Goal::class);

        $athlete = \App\Modules\Athlete\Models\Athlete::findOrFail((int) $request->validated('athlete_id'));
        $user = $request->user();

        if ($user->hasRole('parent') && ! $athlete->parents()->where('users.id', $user->id)->exists()) {
            return response()->json(['message' => 'Parent can only create goals for linked athletes'], 403);
        }

        if ($user->hasRole('coach') && $user->school_id && $athlete->user?->school_id !== $user->school_id) {
            return response()->json(['message' => 'Coach can only create goals for own school athletes'], 403);
        }

        $goal = $this->goalService->createGoal($request->validated());

        return response()->json($goal, 201);
    }

    public function show(Goal $goal): JsonResponse
    {
        $this->authorize('view', $goal);

        $goal->load('athlete');

        return response()->json($goal);
    }

    public function release(ReleaseGoalRequest $request, Goal $goal): JsonResponse
    {
        $this->authorize('release', $goal);

        if (! in_array($goal->status, ['achieved', 'released'], true)) {
            return response()->json(['message' => 'Goal is not ready for release'], 422);
        }

        $pending = WalletTransaction::query()
            ->where('goal_id', $goal->id)
            ->where('status', 'pending')
            ->exists();

        if (! $pending && $goal->status === 'released') {
            return response()->json(['message' => 'Reward already released'], 422);
        }

        $goal = $this->goalService->releaseReward($goal->id, $request->user()->id);

        return response()->json($goal);
    }

    public function walletTransactions(): JsonResponse
    {
        $user = request()->user();
        $athleteIds = $this->resolveAccessibleAthleteIds($user);
        $athleteFilter = request()->query('athlete_id');
        $statusFilter = request()->query('status');

        if (is_string($athleteFilter) && ctype_digit($athleteFilter)) {
            $athleteId = (int) $athleteFilter;
            if (! in_array($athleteId, $athleteIds, true)) {
                return response()->json([], 200);
            }
            $athleteIds = [$athleteId];
        }

        $transactions = $this->goalService->getWalletTransactionsByAthleteIds(
            $athleteIds,
            is_string($statusFilter) ? $statusFilter : null
        );

        return response()->json($transactions);
    }

    public function update(UpdateGoalRequest $request, Goal $goal): JsonResponse
    {
        $this->authorize('update', $goal);

        $updatedGoal = $this->goalService->updateGoal($goal->id, $request->validated());

        return response()->json($updatedGoal);
    }

    public function destroy(Goal $goal): JsonResponse
    {
        $this->authorize('delete', $goal);

        $this->goalService->deleteGoal($goal->id);

        return response()->json(['message' => 'Goal deleted']);
    }

    /**
     * @return array<int, int>
     */
    private function resolveAccessibleAthleteIds(\App\Models\User $user): array
    {
        if ($user->athlete) {
            return [$user->athlete->id];
        }

        if ($user->hasRole('parent')) {
            return $user->children()->pluck('athletes.id')->map(fn ($id) => (int) $id)->all();
        }

        $athleteId = request()->query('athlete_id');
        if (is_string($athleteId) && ctype_digit($athleteId)) {
            return [(int) $athleteId];
        }

        return [];
    }
}
