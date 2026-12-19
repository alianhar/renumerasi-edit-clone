<?php

namespace Tests\Feature;

use App\Models\TahunAnggaran;
use App\Services\TahunAnggaranAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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

        app(TahunAnggaranAktif::class)->daftar(); // isi cache

        // Simulasikan request baru agar benar-benar membaca ulang dari file cache (bukan memo per-request).
        app()->forgetScopedInstances();
        $service = app(TahunAnggaranAktif::class);
        $dariCache = $service->daftar();

        $this->assertContainsOnlyInstancesOf(TahunAnggaran::class, $dariCache);
        $this->assertSame([2026, 2027], $dariCache->pluck('tahun')->all());
        $this->assertSame(2026, $service->terpilih()->tahun);

        Cache::flush();
    }

    public function test_daftar_and_terpilih_are_memoized_within_a_single_request(): void
    {
        config(['cache.default' => 'database']);
        Cache::flush();
        TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        TahunAnggaran::factory()->create(['tahun' => 2027]);

        // Panaskan cache di request pertama.
        app(TahunAnggaranAktif::class)->daftar();
        app()->forgetScopedInstances();

        DB::enableQueryLog();
        DB::flushQueryLog();

        $service = app(TahunAnggaranAktif::class);
        $service->daftar();
        $service->terpilih();
        $service->daftar();
        $service->terpilih();

        $queries = DB::getQueryLog();
        $this->assertCount(1, $queries, 'pemanggilan berulang dalam satu request hanya boleh membaca cache sekali');

        // Invalidasi cache juga membersihkan memo di memori.
        TahunAnggaran::factory()->create(['tahun' => 2028]);
        TahunAnggaranAktif::lupakanCache();

        $this->assertSame([2026, 2027, 2028], $service->daftar()->pluck('tahun')->all());
    }
}
