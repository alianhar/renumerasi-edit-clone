<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Membaca data referensi dari database/seeders/data/*.json (diekstrak dari docs/*.md).
 */
trait ReadsSeedData
{
    /**
     * @return array<int, array<string, mixed>>
     */
    protected function readSeedData(string $file): array
    {
        $path = database_path('seeders/data/'.$file);

        if (! is_file($path)) {
            throw new RuntimeException("Seeder: file data {$file} tidak ditemukan di database/seeders/data/.");
        }

        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Ambil ID dari peta [kunci => id]; gagal keras bila referensi di JSON salah ketik.
     *
     * @param  Collection<array-key, string>  $map
     */
    protected function idFor(Collection $map, string|int $key, string $jenis, string $dipakaiOleh): string
    {
        $id = $map->get($key);

        if ($id === null) {
            throw new RuntimeException(
                "Seeder: {$jenis} '{$key}' tidak ditemukan (dipakai oleh {$dipakaiOleh}). Periksa database/seeders/data/."
            );
        }

        return $id;
    }
}
