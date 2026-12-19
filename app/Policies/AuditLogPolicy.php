<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

/**
 * Riwayat aktivitas (audit_log) bersifat read-only: tidak pernah diubah atau dihapus dari UI (SECURITY.md §6).
 */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
