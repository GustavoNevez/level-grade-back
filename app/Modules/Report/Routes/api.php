<?php

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Report\Http\Controllers\Api\V1\AdminReportController;
use Illuminate\Support\Facades\Route;

Route::bind('athlete', fn (string $value) => Athlete::findOrFail($value));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('admin/reports/overview', [AdminReportController::class, 'overview']);
    Route::get('admin/reports/overview/export', [AdminReportController::class, 'overviewExport']);
    Route::get('admin/reports/athletes/{athlete}', [AdminReportController::class, 'individual'])
        ->where('athlete', '[0-9]+');
    Route::get('admin/reports/athletes/{athlete}/export', [AdminReportController::class, 'individualExport'])
        ->where('athlete', '[0-9]+');
});
