<?php

namespace Tests\Feature;

use App\Models\TahunAnggaran;
use App\Services\TahunAnggaranAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TahunAnggaranAktifTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Regresi: Laravel 13 tidak meng-unserialize objek dari cache (cache.serializable_classes = false),
     * jadi daftar tahun yang di-cache di store yang men-serialize (database/file) harus tetap terbaca.
     */
    public function test_cached_list_survives_a_serializing_cache_store(): void
    {
        config(['cache.default' => 'file']);
        Cache::flush();
        TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        TahunAnggaran::factory()->create(['tahun' => 2027]);

        $service = app(TahunAnggaranAktif::class);
        $service->daftar(); // isi cache

        $dariCache = $service->daftar();

        $this->assertContainsOnlyInstancesOf(TahunAnggaran::class, $dariCache);
        $this->assertSame([2026, 2027], $dariCache->pluck('tahun')->all());
        $this->assertSame(2026, $service->terpilih()->tahun);

        Cache::flush();
    }
}
