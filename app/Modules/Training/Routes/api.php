<?php

use App\Modules\Training\Http\Controllers\Api\V1\TrainingController;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Facades\Route;

Route::bind('training_session', fn (string $value) => TrainingSession::findOrFail($value));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('training-sessions', [TrainingController::class, 'index']);
    Route::post('training-sessions', [TrainingController::class, 'store']);
    Route::get('training-sessions/{training_session}', [TrainingController::class, 'show'])
        ->where('training_session', '[0-9]+');
    Route::patch('training-sessions/{training_session}', [TrainingController::class, 'update'])
        ->where('training_session', '[0-9]+');
    Route::post('training-sessions/{training_session}/attendance', [TrainingController::class, 'recordAttendance'])
        ->where('training_session', '[0-9]+');
    Route::patch('training-sessions/{training_session}/status', [TrainingController::class, 'updateStatus'])
        ->where('training_session', '[0-9]+');
});
