<?php

use App\Modules\Schedule\Http\Controllers\Api\V1\ScheduleController;
use App\Modules\Schedule\Models\Schedule;
use Illuminate\Support\Facades\Route;

Route::bind('schedule', fn (string $value) => Schedule::findOrFail($value));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('schedules', [ScheduleController::class, 'index']);
    Route::post('schedules', [ScheduleController::class, 'store']);
    Route::get('schedules/{schedule}', [ScheduleController::class, 'show'])
        ->where('schedule', '[0-9]+');
    Route::put('schedules/{schedule}', [ScheduleController::class, 'update'])
        ->where('schedule', '[0-9]+');
    Route::delete('schedules/{schedule}', [ScheduleController::class, 'destroy'])
        ->where('schedule', '[0-9]+');
});
