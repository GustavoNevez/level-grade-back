<?php

namespace App\Modules\Goal\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Goal\Http\Requests\CreateGoalRequest;
use App\Modules\Goal\Http\Requests\ReleaseGoalRequest;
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
        $athlete = $user->athlete;

        if (! $athlete) {
            return response()->json([]);
        }

        $this->authorize('viewAny', Goal::class);

        $goals = $this->goalService->getActiveByAthleteId($athlete->id);

        return response()->json($goals);
    }

    public function store(CreateGoalRequest $request): JsonResponse
    {
        $this->authorize('create', Goal::class);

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

        if ($goal->status !== 'active') {
            return response()->json(['message' => 'Goal is not active'], 422);
        }

        $goal = $this->goalService->releaseReward($goal->id, $request->user()->id);

        return response()->json($goal);
    }

    public function walletTransactions(): JsonResponse
    {
        $user = request()->user();
        $athlete = $user->athlete;

        if (! $athlete) {
            return response()->json([]);
        }

        $transactions = $this->goalService->getWalletTransactionsByAthleteId($athlete->id);

        return response()->json($transactions);
    }
}
