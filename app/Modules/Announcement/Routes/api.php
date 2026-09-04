<?php

use App\Modules\Announcement\Http\Controllers\Api\V1\AnnouncementController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('announcements', [AnnouncementController::class, 'index']);
    Route::post('announcements', [AnnouncementController::class, 'store']);
    Route::patch('announcements/{announcement}', [AnnouncementController::class, 'update'])
        ->where('announcement', '[0-9]+');
    Route::patch('announcements/{announcement}/pin', [AnnouncementController::class, 'togglePin'])
        ->where('announcement', '[0-9]+');
    Route::patch('announcements/{announcement}/unpublish', [AnnouncementController::class, 'unpublish'])
        ->where('announcement', '[0-9]+');
});
