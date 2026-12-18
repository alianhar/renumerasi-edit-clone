<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\ResolvesSeedPassword;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    use ResolvesSeedPassword;

    /**
     * Akun super admin awal. Password hanya diisi saat akun dibuat; menjalankan
     * ulang seeder tidak menimpa password yang sudah diganti.
     */
    public function run(): void
    {
        $user = User::firstOrNew(['username' => 'superadmin']);

        if (! $user->exists) {
            $user->password = $this->seedPassword();
            $user->email_verified_at = now();
        }

        $user->fill([
            'name' => 'Super Admin',
            'email' => 'superadmin@uinsu.ac.id',
            'role' => User::ROLE_SUPER_ADMIN,
        ])->save();
    }
}
