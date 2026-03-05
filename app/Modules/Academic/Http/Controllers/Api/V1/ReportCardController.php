<?php

namespace App\Modules\Academic\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Http\Requests\CreateReportCardRequest;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Academic\Services\ReportCardService;
use App\Modules\Athlete\Models\Athlete;
use Illuminate\Http\JsonResponse;

class ReportCardController extends Controller
{
    public function __construct(
        private readonly ReportCardService $reportCardService
    ) {}

    public function index(Athlete $athlete): JsonResponse
    {
        $this->authorize('viewReportCards', $athlete);

        $reportCards = $this->reportCardService->getByAthleteId($athlete->id);

        return response()->json($reportCards);
    }

    public function store(CreateReportCardRequest $request, Athlete $athlete): JsonResponse
    {
        $this->authorize('createReportCard', $athlete);

        $data = array_merge($request->validated(), [
            'athlete_id' => $athlete->id,
            'inserted_by' => $request->user()->id,
        ]);

        $reportCard = $this->reportCardService->createReportCard($data);

        return response()->json($reportCard, 201);
    }

    public function show(Athlete $athlete, ReportCard $reportCard): JsonResponse
    {
        if ($reportCard->athlete_id !== $athlete->id) {
            abort(404);
        }

        $this->authorize('view', $reportCard);

        return response()->json($reportCard);
    }
}
