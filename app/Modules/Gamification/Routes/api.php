<?php

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Http\Controllers\Api\V1\GamificationController;
use Illuminate\Support\Facades\Route;

Route::bind('athlete', fn (string $value) => Athlete::findOrFail($value));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('athletes/{athlete}/xp', [GamificationController::class, 'xpHistory'])
        ->where('athlete', '[0-9]+');
    Route::get('athletes/{athlete}/badges', [GamificationController::class, 'badges'])
        ->where('athlete', '[0-9]+');
    Route::get('rankings', [GamificationController::class, 'rankings']);
});
