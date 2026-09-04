<?php

use App\Modules\Academic\Http\Controllers\Api\V1\ReportCardController;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Athlete\Models\Athlete;
use Illuminate\Support\Facades\Route;

Route::bind('athlete', fn (string $value) => Athlete::findOrFail($value));
Route::bind('report_card', fn (string $value) => ReportCard::findOrFail($value));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('athletes/{athlete}/report-cards', [ReportCardController::class, 'index'])
        ->where('athlete', '[0-9]+');
    Route::post('athletes/{athlete}/report-cards', [ReportCardController::class, 'store'])
        ->where('athlete', '[0-9]+');
    Route::get('athletes/{athlete}/report-cards/{report_card}', [ReportCardController::class, 'show'])
        ->where(['athlete' => '[0-9]+', 'report_card' => '[0-9]+']);
    Route::patch('athletes/{athlete}/report-cards/{report_card}', [ReportCardController::class, 'update'])
        ->where(['athlete' => '[0-9]+', 'report_card' => '[0-9]+']);
    Route::delete('athletes/{athlete}/report-cards/{report_card}', [ReportCardController::class, 'destroy'])
        ->where(['athlete' => '[0-9]+', 'report_card' => '[0-9]+']);
});
