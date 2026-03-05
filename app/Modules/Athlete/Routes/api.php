<?php

use App\Modules\Athlete\Http\Controllers\Api\V1\AthleteController;
use App\Modules\Athlete\Models\Athlete;
use Illuminate\Support\Facades\Route;

Route::bind('athlete', fn (string $value) => Athlete::findOrFail($value));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('athletes/{athlete}', [AthleteController::class, 'show'])
        ->where('athlete', '[0-9]+');
    Route::put('athletes/{athlete}', [AthleteController::class, 'update'])
        ->where('athlete', '[0-9]+');
    Route::get('athletes/{athlete}/attributes', [AthleteController::class, 'showAttributes'])
        ->where('athlete', '[0-9]+');
    Route::put('athletes/{athlete}/attributes', [AthleteController::class, 'updateAttributes'])
        ->where('athlete', '[0-9]+');
});
