<?php

namespace App\Policies;

use App\Models\Iku;
use App\Models\User;

/**
 * Sementara semua aksi IKU hanya untuk super_admin. Saat daftar role final ada,
 * ubah di Policy (bukan di controller). Kunci tahun anggaran ditegakkan di IkuTahunGuard.
 */
class IkuPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Iku $iku): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Iku $iku): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, Iku $iku): bool
    {
        return $user->isSuperAdmin();
    }

    /** Mengisi realisasi dan target/realisasi per unit. */
    public function realisasi(User $user, Iku $iku): bool
    {
        return $user->isSuperAdmin();
    }
}
