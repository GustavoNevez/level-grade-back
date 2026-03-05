<?php

namespace App\Modules\Athlete\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Athlete\Http\Requests\UpdateAthleteAttributeRequest;
use App\Modules\Athlete\Http\Requests\UpdateAthleteRequest;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Athlete\Services\AthleteService;
use Illuminate\Http\JsonResponse;

class AthleteController extends Controller
{
    public function __construct(
        private readonly AthleteService $athleteService
    ) {}

    public function show(Athlete $athlete): JsonResponse
    {
        $this->authorize('view', $athlete);

        $athlete->load(['user', 'attributes', 'reportCards', 'goals', 'badges', 'xpTransactions', 'attendance']);

        return response()->json($athlete);
    }

    public function update(UpdateAthleteRequest $request, Athlete $athlete): JsonResponse
    {
        $this->authorize('update', $athlete);

        $data = $request->validated();
        if (isset($data['name'])) {
            $athlete->user->update(['name' => $data['name']]);
        }
        unset($data['name']);

        if (! empty($data)) {
            $athlete = $this->athleteService->updateAthlete($athlete->id, $data);
        }

        $athlete->load(['user', 'attributes']);

        return response()->json($athlete);
    }

    public function showAttributes(Athlete $athlete): JsonResponse
    {
        $this->authorize('view', $athlete);

        $attributes = $this->athleteService->getAttributes($athlete->id);

        return response()->json($attributes ?? ['athlete_id' => $athlete->id]);
    }

    public function updateAttributes(UpdateAthleteAttributeRequest $request, Athlete $athlete): JsonResponse
    {
        $this->authorize('updateAttributes', $athlete);

        $attributes = $this->athleteService->updateAttributes($athlete->id, $request->validated());

        return response()->json($attributes);
    }
}
