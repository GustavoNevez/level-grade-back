<?php

namespace App\Providers;

use App\Modules\Schedule\Models\Schedule;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Modules\Schedule\Policies\SchedulePolicy;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Academic\Policies\ReportCardPolicy;
use App\Modules\Goal\Models\Goal;
use App\Modules\Goal\Policies\GoalPolicy;
use App\Modules\Notification\Models\Notification;
use App\Modules\Notification\Policies\NotificationPolicy;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Policies\TrainingPolicy;
use App\Modules\Athlete\Models\Athlete;
use App\Modules\Athlete\Policies\AthletePolicy;
use App\Modules\School\Models\School;
use App\Modules\School\Policies\SchoolPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinutes(15, 5)->by($request->ip());
        });

        Gate::define('viewReportCards', function (\App\Models\User $user, \App\Modules\Athlete\Models\Athlete $athlete) {
            return (new ReportCardPolicy)->viewAny($user, $athlete);
        });
        Gate::define('createReportCard', function (\App\Models\User $user, \App\Modules\Athlete\Models\Athlete $athlete) {
            return (new ReportCardPolicy)->create($user, $athlete);
        });

        Gate::policy(Schedule::class, SchedulePolicy::class);
        Gate::policy(School::class, SchoolPolicy::class);
        Gate::policy(Athlete::class, AthletePolicy::class);
        Gate::policy(ReportCard::class, ReportCardPolicy::class);
        Gate::policy(Goal::class, GoalPolicy::class);
        Gate::policy(TrainingSession::class, TrainingPolicy::class);
        Gate::policy(Notification::class, NotificationPolicy::class);
    }
}
