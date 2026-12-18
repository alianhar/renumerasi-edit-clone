<?php

namespace App\Policies;

use App\Models\KatalogKegiatan;
use App\Models\User;

/**
 * Katalog kegiatan IKU. Sementara hanya super_admin; ubah di sini bila role final ada.
 */
class KatalogKegiatanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, KatalogKegiatan $kegiatan): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, KatalogKegiatan $kegiatan): bool
    {
        return $user->isSuperAdmin();
    }
}
