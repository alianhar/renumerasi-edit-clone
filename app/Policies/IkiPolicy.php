<?php

namespace App\Policies;

use App\Models\Iki;
use App\Models\User;

class IkiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Iki $iki): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Iki $iki): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, Iki $iki): bool
    {
        return $user->isSuperAdmin();
    }
}
