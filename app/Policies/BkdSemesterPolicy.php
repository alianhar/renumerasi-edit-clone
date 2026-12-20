<?php

namespace App\Policies;

use App\Models\BkdSemester;
use App\Models\User;

class BkdSemesterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, BkdSemester $record): bool
    {
        return $user->isSuperAdmin();
    }
}
