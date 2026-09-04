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

    public function update(User $user, Goal $goal): bool
    {
        return $this->isParentOrAthlete($user, $goal);
    }

    public function delete(User $user, Goal $goal): bool
    {
        return $this->isParentOrAthlete($user, $goal);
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

        if ($user->hasRole(['admin', 'super_admin'])) {
            return true;
        }

        if ($user->hasRole('coach') && $user->school_id && $goal->athlete->user?->school_id === $user->school_id) {
            return true;
        }

        if ($user->hasRole('parent')) {
            return $goal->athlete->parents()->where('users.id', $user->id)->exists();
        }

        return false;
    }
}
