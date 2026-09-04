<?php

use App\Modules\Admin\Http\Controllers\Api\V1\AdminHighlightAthleteController;
use App\Modules\Admin\Http\Controllers\Api\V1\AdminUserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('users', [AdminUserController::class, 'index']);
    Route::patch('users/{user}', [AdminUserController::class, 'update'])
        ->where('user', '[0-9]+');
    Route::post('users/invite', [AdminUserController::class, 'invite']);
    Route::get('admin/highlight-athlete', [AdminHighlightAthleteController::class, 'show']);
});
