<?php

namespace App\Modules\Report\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Report\Services\AdminReportService;
use App\Modules\Report\Support\ReportExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function __construct(
        private readonly AdminReportService $reportService,
        private readonly ReportExporter $reportExporter
    ) {}

    public function overview(Request $request): JsonResponse
    {
        $filters = $this->validateFilters($request, false);
        $report = $this->reportService->buildOverview($request->user(), $filters);

        return response()->json($report);
    }

    public function overviewExport(Request $request): StreamedResponse|Response
    {
        $payload = $this->validateFilters($request, true);
        $format = $payload['format'];
        unset($payload['format']);

        $report = $this->reportService->buildOverview($request->user(), $payload);

        if ($format === 'csv') {
            $csv = $this->reportExporter->overviewToCsv($report);

            return response()->streamDownload(
                static fn () => print $csv,
                'admin-overview-report.csv',
                ['Content-Type' => 'text/csv; charset=UTF-8']
            );
        }

        $pdf = $this->reportExporter->overviewToPdf($report);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="admin-overview-report.pdf"',
        ]);
    }

    public function individual(Request $request, Athlete $athlete): JsonResponse
    {
        $filters = $this->validateFilters($request, false);
        $report = $this->reportService->buildIndividual($request->user(), $athlete, $filters);

        return response()->json($report);
    }

    public function individualExport(Request $request, Athlete $athlete): StreamedResponse|Response
    {
        $payload = $this->validateFilters($request, true);
        $format = $payload['format'];
        unset($payload['format']);

        $report = $this->reportService->buildIndividual($request->user(), $athlete, $payload);

        if ($format === 'csv') {
            $csv = $this->reportExporter->individualToCsv($report);

            return response()->streamDownload(
                static fn () => print $csv,
                "admin-athlete-{$athlete->id}-report.csv",
                ['Content-Type' => 'text/csv; charset=UTF-8']
            );
        }

        $pdf = $this->reportExporter->individualToPdf($report);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"admin-athlete-{$athlete->id}-report.pdf\"",
        ]);
    }

    private function validateFilters(Request $request, bool $includeFormat): array
    {
        $rules = [
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'coach_id' => ['nullable', 'integer', 'exists:users,id'],
            'period' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];

        if ($includeFormat) {
            $rules['format'] = ['required', 'in:csv,pdf'];
        }

        return $request->validate($rules);
    }
}
