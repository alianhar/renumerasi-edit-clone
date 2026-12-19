<?php

namespace App\Policies;

use App\Models\SifatKomponen;
use App\Models\User;

class SifatKomponenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, SifatKomponen $sifatKomponen): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, SifatKomponen $sifatKomponen): bool
    {
        return $user->isSuperAdmin();
    }
}
