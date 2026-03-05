<?php

namespace App\Modules\Goal\Policies;

use App\Models\User;
use App\Modules\Goal\Models\Goal;

class GoalPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Goal $goal): bool
    {
        return $this->isParentOrAthlete($user, $goal);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['parent', 'admin', 'super_admin']);
    }

    public function release(User $user, Goal $goal): bool
    {
        return $this->isParentOrAthlete($user, $goal);
    }

    private function isParentOrAthlete(User $user, Goal $goal): bool
    {
        if ($user->id === $goal->athlete->user_id) {
            return true;
        }

        return $user->hasRole(['parent', 'admin', 'super_admin']);
    }
}
