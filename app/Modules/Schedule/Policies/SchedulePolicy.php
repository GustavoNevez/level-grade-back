<?php

namespace App\Modules\Schedule\Policies;

use App\Models\User;
use App\Modules\Schedule\Models\Schedule;

class SchedulePolicy
{
    /**
     * Determine whether the user can view any schedules.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['coach', 'admin', 'super_admin']);
    }

    /**
     * Determine whether the user can view the schedule.
     */
    public function view(User $user, Schedule $schedule): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (
            $user->hasRole('admin')
            && $user->school_id !== null
            && $schedule->user?->school_id === $user->school_id
        ) {
            return true;
        }

        return $user->id === $schedule->user_id;
    }

    /**
     * Determine whether the user can create schedules.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(['coach', 'admin', 'super_admin']);
    }

    /**
     * Determine whether the user can update the schedule.
     */
    public function update(User $user, Schedule $schedule): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (
            $user->hasRole('admin')
            && $user->school_id !== null
            && $schedule->user?->school_id === $user->school_id
        ) {
            return true;
        }

        return $user->id === $schedule->user_id;
    }

    /**
     * Determine whether the user can delete the schedule.
     */
    public function delete(User $user, Schedule $schedule): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (
            $user->hasRole('admin')
            && $user->school_id !== null
            && $schedule->user?->school_id === $user->school_id
        ) {
            return true;
        }

        return $user->id === $schedule->user_id;
    }
}
