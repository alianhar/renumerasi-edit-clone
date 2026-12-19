<?php

namespace App\Policies;

use App\Models\JabatanRemunerasi;
use App\Models\User;

class JabatanRemunerasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, JabatanRemunerasi $jabatan): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, JabatanRemunerasi $jabatan): bool
    {
        return $user->isSuperAdmin();
    }
}
