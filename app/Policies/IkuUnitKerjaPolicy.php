<?php

namespace App\Policies;

use App\Models\IkuUnitKerja;
use App\Models\User;

/**
 * Target & realisasi IKU per unit kerja. Sementara hanya super_admin; ubah di sini bila role final ada.
 */
class IkuUnitKerjaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, IkuUnitKerja $baris): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, IkuUnitKerja $baris): bool
    {
        return $user->isSuperAdmin();
    }
}
