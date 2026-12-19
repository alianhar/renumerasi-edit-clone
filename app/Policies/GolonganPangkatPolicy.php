<?php

namespace App\Policies;

use App\Models\GolonganPangkat;
use App\Models\User;

class GolonganPangkatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, GolonganPangkat $golonganPangkat): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, GolonganPangkat $golonganPangkat): bool
    {
        return $user->isSuperAdmin();
    }
}
