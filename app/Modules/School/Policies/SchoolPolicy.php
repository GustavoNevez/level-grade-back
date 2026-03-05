<?php

namespace App\Modules\School\Policies;

use App\Models\User;
use App\Modules\School\Models\School;

class SchoolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['admin', 'super_admin']);
    }

    public function view(User $user, School $school): bool
    {
        return $user->hasRole(['admin', 'super_admin']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('super_admin');
    }

    public function update(User $user, School $school): bool
    {
        return $user->hasRole(['admin', 'super_admin']);
    }

    public function delete(User $user, School $school): bool
    {
        return $user->hasRole('super_admin');
    }
}
