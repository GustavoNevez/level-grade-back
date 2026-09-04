<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('health', function () {
        return response()->json([
            'status' => 'ok',
            'service' => 'level-grade-back',
        ]);
    });

    require base_path('app/Modules/Auth/Routes/api.php');
    require base_path('app/Modules/Schedule/Routes/api.php');
    require base_path('app/Modules/School/Routes/api.php');
    require base_path('app/Modules/Athlete/Routes/api.php');
    require base_path('app/Modules/Academic/Routes/api.php');
    require base_path('app/Modules/Goal/Routes/api.php');
    require base_path('app/Modules/Training/Routes/api.php');
    require base_path('app/Modules/Notification/Routes/api.php');
    require base_path('app/Modules/Announcement/Routes/api.php');
    require base_path('app/Modules/Gamification/Routes/api.php');
    require base_path('app/Modules/Profile/Routes/api.php');
    require base_path('app/Modules/Report/Routes/api.php');
    require base_path('app/Modules/Admin/Routes/api.php');
});
