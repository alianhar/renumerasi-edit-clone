<?php

namespace App\Policies;

use App\Models\SubIki;
use App\Models\User;

class SubIkiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, SubIki $subIki): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, SubIki $subIki): bool
    {
        return $user->isSuperAdmin();
    }
}
