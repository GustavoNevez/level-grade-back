<?php

namespace App\Modules\Admin\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Services\AdminHighlightAthleteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminHighlightAthleteController extends Controller
{
    public function __construct(
        private readonly AdminHighlightAthleteService $service
    ) {}

    public function show(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'coach_id' => ['nullable', 'integer', 'exists:users,id'],
            'athlete_id' => ['nullable', 'integer', 'exists:athletes,id'],
            'period' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return response()->json($this->service->resolve($request->user(), $filters));
    }
}
