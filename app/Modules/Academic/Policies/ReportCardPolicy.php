<?php

namespace App\Modules\Academic\Policies;

use App\Models\User;
use App\Modules\Academic\Models\ReportCard;
use App\Modules\Athlete\Models\Athlete;

class ReportCardPolicy
{
    public function viewAny(User $user, Athlete $athlete): bool
    {
        if ($user->id === $athlete->user_id) {
            return true;
        }

        return $user->hasRole(['coach', 'admin', 'super_admin', 'parent']);
    }

    public function view(User $user, ReportCard $reportCard): bool
    {
        if ($user->id === $reportCard->athlete->user_id) {
            return true;
        }

        return $user->hasRole(['coach', 'admin', 'super_admin', 'parent']);
    }

    public function create(User $user, Athlete $athlete): bool
    {
        if ($user->id === $athlete->user_id) {
            return true;
        }

        return $user->hasRole(['parent', 'coach', 'admin', 'super_admin']);
    }

    public function update(User $user, ReportCard $reportCard): bool
    {
        if ($user->id === $reportCard->athlete->user_id) {
            return true;
        }

        return $user->hasRole(['parent', 'coach', 'admin', 'super_admin']);
    }

    public function delete(User $user, ReportCard $reportCard): bool
    {
        if ($user->id === $reportCard->athlete->user_id) {
            return true;
        }

        return $user->hasRole(['parent', 'coach', 'admin', 'super_admin']);
    }
}
