<?php

namespace App\Modules\Training\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Training\Http\Requests\CreateTrainingSessionRequest;
use App\Modules\Training\Http\Requests\RecordAttendanceRequest;
use App\Modules\Training\Http\Requests\UpdateTrainingSessionRequest;
use App\Modules\Training\Http\Requests\UpdateTrainingStatusRequest;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Services\TrainingService;
use App\Models\User;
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

        $filters = request()->only(['status', 'date_from', 'date_to']);
        $athleteIds = $this->resolveAccessibleAthleteIds($user);

        if (is_array($athleteIds) && $athleteIds === []) {
            return response()->json([]);
        }

        $sessions = $this->trainingService->listBySchool($user->school_id, $filters, $athleteIds);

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

        $trainingSession->load(['coach', 'school', 'attendances.athlete.user']);

        return response()->json($trainingSession);
    }

    public function update(UpdateTrainingSessionRequest $request, TrainingSession $trainingSession): JsonResponse
    {
        $this->authorize('recordAttendance', $trainingSession);

        $updatedSession = $this->trainingService->updateSession($trainingSession->id, $request->validated());

        return response()->json($updatedSession);
    }

    public function recordAttendance(RecordAttendanceRequest $request, TrainingSession $trainingSession): JsonResponse
    {
        $this->authorize('recordAttendance', $trainingSession);

        $this->trainingService->recordAttendance($trainingSession->id, $request->validated('attendances'));

        $trainingSession->load('attendances.athlete');

        return response()->json($trainingSession);
    }

    public function updateStatus(UpdateTrainingStatusRequest $request, TrainingSession $trainingSession): JsonResponse
    {
        $this->authorize('recordAttendance', $trainingSession);

        $updatedSession = $this->trainingService->updateSessionStatus(
            $trainingSession->id,
            (string) $request->validated('status')
        );

        return response()->json($updatedSession);
    }

    /**
     * @return array<int, int>|null
     */
    private function resolveAccessibleAthleteIds(User $user): ?array
    {
        $athleteFilter = request()->query('athlete_id');
        $requestedAthleteId = is_string($athleteFilter) && ctype_digit($athleteFilter)
            ? (int) $athleteFilter
            : null;

        if ($user->hasRole('athlete')) {
            $athleteIds = $user->athlete ? [$user->athlete->id] : [];

            if ($requestedAthleteId === null) {
                return $athleteIds;
            }

            return in_array($requestedAthleteId, $athleteIds, true) ? [$requestedAthleteId] : [];
        }

        if ($user->hasRole('parent')) {
            $athleteIds = $user->children()->pluck('athletes.id')->map(fn ($id) => (int) $id)->all();

            if ($requestedAthleteId === null) {
                return $athleteIds;
            }

            return in_array($requestedAthleteId, $athleteIds, true) ? [$requestedAthleteId] : [];
        }

        if ($requestedAthleteId !== null) {
            return [$requestedAthleteId];
        }

        return null;
    }
}
