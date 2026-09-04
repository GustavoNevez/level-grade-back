<?php

use App\Modules\Goal\Http\Controllers\Api\V1\GoalController;
use App\Modules\Goal\Models\Goal;
use Illuminate\Support\Facades\Route;

Route::bind('goal', fn (string $value) => Goal::findOrFail($value));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('goals', [GoalController::class, 'index']);
    Route::post('goals', [GoalController::class, 'store']);
    Route::get('goals/{goal}', [GoalController::class, 'show'])
        ->where('goal', '[0-9]+');
    Route::patch('goals/{goal}', [GoalController::class, 'update'])
        ->where('goal', '[0-9]+');
    Route::delete('goals/{goal}', [GoalController::class, 'destroy'])
        ->where('goal', '[0-9]+');
    Route::patch('goals/{goal}/release', [GoalController::class, 'release'])
        ->where('goal', '[0-9]+');
    Route::get('wallet/transactions', [GoalController::class, 'walletTransactions']);
});
