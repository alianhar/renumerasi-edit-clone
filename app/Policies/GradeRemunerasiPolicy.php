<?php

namespace App\Policies;

use App\Models\GradeRemunerasi;
use App\Models\User;

class GradeRemunerasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, GradeRemunerasi $grade): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, GradeRemunerasi $grade): bool
    {
        return $user->isSuperAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
