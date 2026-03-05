<?php

use App\Modules\School\Http\Controllers\Api\V1\SchoolController;
use App\Modules\School\Models\School;
use Illuminate\Support\Facades\Route;

Route::bind('school', fn (string $value) => School::findOrFail($value));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('schools', [SchoolController::class, 'index']);
    Route::post('schools', [SchoolController::class, 'store']);
    Route::get('schools/{school}', [SchoolController::class, 'show'])
        ->where('school', '[0-9]+');
    Route::put('schools/{school}', [SchoolController::class, 'update'])
        ->where('school', '[0-9]+');
    Route::delete('schools/{school}', [SchoolController::class, 'destroy'])
        ->where('school', '[0-9]+');
});
