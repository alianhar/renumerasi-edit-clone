<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

trait ResolvesSeedPassword
{
    /**
     * Password akun seeder dari SEED_ADMIN_PASSWORD. Default 'password' hanya untuk local/testing.
     */
    protected function seedPassword(): string
    {
        $password = config('seeder.admin_password');

        if (filled($password)) {
            return $password;
        }

        if (app()->environment(['local', 'testing'])) {
            return 'password';
        }

        throw new RuntimeException(
            'SEED_ADMIN_PASSWORD wajib diisi di .env untuk environment '.app()->environment().'.'
        );
    }
}
