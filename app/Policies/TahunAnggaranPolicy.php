<?php

namespace App\Policies;

use App\Models\TahunAnggaran;
use App\Models\User;

/**
 * Sementara semua aksi master hanya untuk super_admin. Saat daftar role final ada,
 * ubah di Policy (bukan di controller).
 */
class TahunAnggaranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, TahunAnggaran $tahunAnggaran): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, TahunAnggaran $tahunAnggaran): bool
    {
        return $user->isSuperAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
