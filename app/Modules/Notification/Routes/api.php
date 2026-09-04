<?php

use App\Modules\Notification\Http\Controllers\Api\V1\NotificationController;
use App\Modules\Notification\Models\Notification;
use Illuminate\Support\Facades\Route;

Route::bind('notification', fn (string $value) => Notification::findOrFail($value));

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('notifications/device', [NotificationController::class, 'upsertDevice']);
    Route::delete('notifications/device', [NotificationController::class, 'deleteDevice']);
    Route::patch('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->where('notification', '[0-9]+');
});
