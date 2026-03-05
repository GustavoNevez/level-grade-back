<?php

namespace App\Modules\Athlete\Policies;

use App\Models\User;
use App\Modules\Athlete\Models\Athlete;

class AthletePolicy
{
    public function view(User $user, Athlete $athlete): bool
    {
        if ($user->id === $athlete->user_id) {
            return true;
        }

        if ($user->hasRole('parent')) {
            return $this->isParentOfAthlete($user, $athlete);
        }

        return $user->hasRole(['coach', 'admin', 'super_admin']);
    }

    public function update(User $user, Athlete $athlete): bool
    {
        if ($user->id === $athlete->user_id) {
            return true;
        }

        return $user->hasRole(['coach', 'admin', 'super_admin']);
    }

    public function updateAttributes(User $user, Athlete $athlete): bool
    {
        return $user->hasRole(['coach', 'admin', 'super_admin']);
    }

    private function isParentOfAthlete(User $user, Athlete $athlete): bool
    {
        return $athlete->parents()->where('parent_id', $user->id)->exists();
    }
}
