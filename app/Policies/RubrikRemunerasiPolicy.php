<?php

namespace App\Policies;

use App\Models\RubrikRemunerasi;
use App\Models\User;

class RubrikRemunerasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function simulate(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function viewComparison(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function createComparison(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function deleteComparison(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
