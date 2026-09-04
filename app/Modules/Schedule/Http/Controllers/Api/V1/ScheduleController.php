<?php

namespace App\Modules\Schedule\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Schedule\Http\Requests\CreateScheduleRequest;
use App\Modules\Schedule\Http\Requests\UpdateScheduleRequest;
use App\Modules\Schedule\Models\Schedule;
use App\Modules\Schedule\Repositories\ScheduleRepository;
use App\Modules\Schedule\Services\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleRepository $scheduleRepository,
        private readonly ScheduleService $scheduleService
    ) {}

    /**
     * Display a listing of schedules.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Schedule::class);

        $schedules = $this->scheduleRepository->paginateForActor(
            $request->user(),
            $request->integer('per_page', 15),
            $this->resolveSchoolScope($request)
        );

        return response()->json($schedules);
    }

    /**
     * Store a newly created schedule.
     */
    public function store(CreateScheduleRequest $request): JsonResponse
    {
        $schedule = $this->scheduleService->createSchedule(
            $request->validated(),
            $request->user()->id
        );
        $schedule->loadMissing(['user', 'slots']);

        return response()->json($schedule, 201);
    }

    /**
     * Display the specified schedule.
     */
    public function show(Schedule $schedule): JsonResponse
    {
        $this->authorize('view', $schedule);

        $schedule->load(['user', 'slots']);

        return response()->json($schedule);
    }

    /**
     * Update the specified schedule.
     */
    public function update(UpdateScheduleRequest $request, Schedule $schedule): JsonResponse
    {
        $schedule = $this->scheduleService->updateSchedule(
            $schedule,
            $request->validated()
        );
        $schedule->loadMissing(['user', 'slots']);

        return response()->json($schedule);
    }

    /**
     * Remove the specified schedule.
     */
    public function destroy(Schedule $schedule): JsonResponse
    {
        $this->authorize('delete', $schedule);

        $this->scheduleService->deleteSchedule($schedule);

        return response()->json(null, 204);
    }

    private function resolveSchoolScope(Request $request): ?int
    {
        $actor = $request->user();

        if ($actor->hasRole('super_admin')) {
            $requestedSchoolId = $request->integer('school_id');

            return $requestedSchoolId > 0 ? $requestedSchoolId : null;
        }

        if (! $actor->hasRole('admin')) {
            return null;
        }

        if ($actor->school_id === null) {
            throw ValidationException::withMessages([
                'school_id' => ['Authenticated admin must be associated with a school.'],
            ]);
        }

        return (int) $actor->school_id;
    }
}
