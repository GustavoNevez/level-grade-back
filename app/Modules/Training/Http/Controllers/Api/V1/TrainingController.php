<?php

namespace App\Modules\Training\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Training\Http\Requests\CreateTrainingSessionRequest;
use App\Modules\Training\Http\Requests\RecordAttendanceRequest;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Services\TrainingService;
use Illuminate\Http\JsonResponse;

class TrainingController extends Controller
{
    public function __construct(
        private readonly TrainingService $trainingService
    ) {}

    public function index(): JsonResponse
    {
        $user = request()->user();

        if (! $user->school_id) {
            return response()->json([]);
        }

        $this->authorize('viewAny', TrainingSession::class);

        $sessions = $this->trainingService->getUpcomingAndRecent($user->school_id);

        return response()->json($sessions);
    }

    public function store(CreateTrainingSessionRequest $request): JsonResponse
    {
        $this->authorize('create', TrainingSession::class);

        $data = array_merge($request->validated(), [
            'coach_id' => $request->user()->id,
        ]);

        $session = $this->trainingService->createSession($data);

        return response()->json($session, 201);
    }

    public function show(TrainingSession $trainingSession): JsonResponse
    {
        $this->authorize('view', $trainingSession);

        $trainingSession->load(['coach', 'school', 'attendances.athlete']);

        return response()->json($trainingSession);
    }

    public function recordAttendance(RecordAttendanceRequest $request, TrainingSession $trainingSession): JsonResponse
    {
        $this->authorize('recordAttendance', $trainingSession);

        $this->trainingService->recordAttendance($trainingSession->id, $request->validated('attendances'));

        $trainingSession->load('attendances.athlete');

        return response()->json($trainingSession);
    }
}
