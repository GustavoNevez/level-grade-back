<?php

use App\Modules\Athlete\Models\Athlete;
use App\Modules\Gamification\Models\Badge;
use App\Modules\Profile\Http\Controllers\Api\V1\AthleteProfileController;
use App\Modules\Profile\Http\Controllers\Api\V1\CoachProfileController;
use App\Modules\Profile\Http\Controllers\Api\V1\ParentProfileController;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Facades\Route;

Route::bind('athlete', fn (string $value) => Athlete::findOrFail($value));
Route::bind('badge', fn (string $value) => Badge::findOrFail($value));
Route::bind('training_session', fn (string $value) => TrainingSession::findOrFail($value));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('coach/dashboard', [CoachProfileController::class, 'dashboard']);
    Route::get('coach/team', [CoachProfileController::class, 'team']);
    Route::get('coach/team/{athlete}', [CoachProfileController::class, 'athleteProfile'])
        ->where('athlete', '[0-9]+');

    Route::get('parent/children', [ParentProfileController::class, 'children']);

    Route::get('athlete/dashboard', [AthleteProfileController::class, 'dashboard']);
    Route::get('athlete/profile', [AthleteProfileController::class, 'profile']);
    Route::get('athlete/achievements', [AthleteProfileController::class, 'achievements']);
    Route::get('athlete/achievements/badges/{badge}', [AthleteProfileController::class, 'badgeDetail'])
        ->where('badge', '[0-9]+');
    Route::get('athlete/evolution', [AthleteProfileController::class, 'evolution']);
    Route::get('athlete/trainings', [AthleteProfileController::class, 'trainings']);
    Route::get('athlete/trainings/{training_session}', [AthleteProfileController::class, 'trainingDetail'])
        ->where('training_session', '[0-9]+');
});
