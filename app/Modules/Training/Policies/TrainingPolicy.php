<?php

namespace App\Modules\Training\Policies;

use App\Models\User;
use App\Modules\Training\Models\TrainingSession;

class TrainingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, TrainingSession $session): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['coach', 'admin', 'super_admin']);
    }

    public function recordAttendance(User $user, TrainingSession $session): bool
    {
        if ($user->id === $session->coach_id) {
            return true;
        }

        return $user->hasRole(['admin', 'super_admin']);
    }
}
