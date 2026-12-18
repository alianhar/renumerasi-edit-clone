<?php

namespace Tests\Feature\Iku;

use App\Models\AuditLog;
use App\Models\Iku;
use App\Models\KatalogKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\TahunAnggaranAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KatalogKegiatanTest extends TestCase
{
    use RefreshDatabase;

    private TahunAnggaran $tahun;

    private Iku $iku;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tahun = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        $this->iku = Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id, 'kode_iku' => 'IKU.UJI.01']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    private function kegiatan(array $atribut = [], ?Iku $iku = null): KatalogKegiatan
    {
        return KatalogKegiatan::factory()->create(['iku_id' => ($iku ?? $this->iku)->id, ...$atribut]);
    }

    private function payload(array $timpa = []): array
    {
        return [
            'iku_id' => $this->iku->id,
            'kode_kegiatan' => 'KEG-01',
            'nama_kegiatan' => 'Penyusunan laporan keuangan',
            'output' => 'Laporan keuangan',
            ...$timpa,
        ];
    }

    // ------------------------------------------------------------------ otorisasi

    public function test_guest_is_redirected_or_rejected(): void
    {
        $kegiatan = $this->kegiatan();

        $this->get(route('iku.katalog.index'))->assertRedirect(route('login'));
        $this->getJson(route('iku.katalog.data'))->assertUnauthorized();
        $this->postJson(route('iku.katalog.store'), $this->payload())->assertUnauthorized();
        $this->deleteJson(route('iku.katalog.destroy', $kegiatan))->assertUnauthorized();
    }

    public function test_pegawai_is_forbidden_on_every_route(): void
    {
        $kegiatan = $this->kegiatan();
        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);

        $this->actingAs($pegawai)->get(route('iku.katalog.index'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('iku.katalog.data'))->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('iku.katalog.store'), $this->payload())->assertForbidden();
        $this->actingAs($pegawai)->putJson(route('iku.katalog.update', $kegiatan), ['kode_kegiatan' => 'X', 'nama_kegiatan' => 'Y', 'updated_at' => $kegiatan->updated_at->toJSON()])->assertForbidden();
        $this->actingAs($pegawai)->deleteJson(route('iku.katalog.destroy', $kegiatan))->assertForbidden();

        $this->assertSame(1, KatalogKegiatan::count());
    }

    // --------------------------------------------------------------------- daftar

    public function test_page_renders_with_active_menu_and_iku_choices(): void
    {
        $html = $this->actingAs($this->admin())->get(route('iku.katalog.index'))
            ->assertOk()
            ->assertViewIs('iku.katalog.index')
            ->assertSee('Tambah Kegiatan')
            ->assertSee('IKU.UJI.01')
            ->getContent();

        // Hanya "Katalog Kegiatan" yang aktif di sidebar; "Daftar IKU" tidak ikut menyala.
        $this->assertSame(1, preg_match_all('#<a href="[^"]+"\s+aria-current="page"\s+class="flex items-center gap-3 px-3 min-h-11#', $html));
        $this->assertStringContainsString('href="'.route('iku.katalog.index').'"', $html);
    }

    public function test_data_lists_only_selected_year_ordered_by_iku_then_code(): void
    {
        $iku2 = Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id, 'kode_iku' => 'IKU.UJI.02']);
        $tahunLain = TahunAnggaran::factory()->create(['tahun' => 2027]);
        $ikuLain = Iku::factory()->create(['tahun_anggaran_id' => $tahunLain->id, 'kode_iku' => 'IKU.UJI.99']);
        $this->kegiatan(['kode_kegiatan' => 'B']);
        $this->kegiatan(['kode_kegiatan' => 'A']);
        $this->kegiatan(['kode_kegiatan' => 'Z'], $iku2);
        $this->kegiatan(['kode_kegiatan' => 'TAHUN-LAIN'], $ikuLain);
        $dihapus = $this->kegiatan(['kode_kegiatan' => 'DIHAPUS']);
        $dihapus->delete();

        $respons = $this->actingAs($this->admin())->getJson(route('iku.katalog.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => [['id', 'iku_id', 'kode_iku', 'kode_kegiatan', 'nama_kegiatan', 'output', 'updated_at']]]);

        $this->assertSame(['A', 'B', 'Z'], collect($respons->json('data'))->pluck('kode_kegiatan')->all());
        $this->assertSame(['IKU.UJI.01', 'IKU.UJI.01', 'IKU.UJI.02'], collect($respons->json('data'))->pluck('kode_iku')->all());
    }

    public function test_data_query_count_does_not_grow_with_rows(): void
    {
        $this->kegiatan();
        $admin = $this->admin();
        $this->actingAs($admin)->getJson(route('iku.katalog.data'))->assertOk(); // memanaskan cache daftar tahun

        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('iku.katalog.data'))->assertOk();
        $sedikit = count(DB::getQueryLog());

        KatalogKegiatan::factory()->count(20)->create(['iku_id' => $this->iku->id]);
        DB::flushQueryLog();
        $this->actingAs($admin)->getJson(route('iku.katalog.data'))->assertJsonCount(21, 'data');

        $this->assertSame($sedikit, count(DB::getQueryLog()));
    }

    // --------------------------------------------------------------------- tambah

    public function test_admin_adds_a_kegiatan_and_it_is_audited(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.katalog.store'), $this->payload(['kode_kegiatan' => '  KEG-01  ']))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Kegiatan "KEG-01" berhasil ditambahkan.');

        $kegiatan = KatalogKegiatan::where('iku_id', $this->iku->id)->firstOrFail();
        $this->assertSame('KEG-01', $kegiatan->kode_kegiatan);

        $log = AuditLog::where('entitas_id', $kegiatan->id)->firstOrFail();
        $this->assertSame('CREATE', $log->aksi);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('Penyusunan laporan keuangan', $log->payload_diff['sesudah']['nama_kegiatan']);
    }

    public function test_output_is_optional(): void
    {
        $this->actingAs($this->admin())->postJson(route('iku.katalog.store'), $this->payload(['output' => '']))->assertCreated();

        $this->assertNull(KatalogKegiatan::firstOrFail()->output);
    }

    public function test_code_is_unique_per_iku_including_deleted_but_reusable_on_another_iku(): void
    {
        $iku2 = Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id, 'kode_iku' => 'IKU.UJI.02']);
        $ada = $this->kegiatan(['kode_kegiatan' => 'KEG-01']);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.katalog.store'), $this->payload())
            ->assertUnprocessable()
            ->assertJsonPath('errors.kode_kegiatan.0', 'Kode kegiatan ini sudah dipakai pada IKU tersebut (mungkin pada kegiatan yang pernah dihapus).');

        $ada->delete();
        $this->actingAs($admin)->postJson(route('iku.katalog.store'), $this->payload())->assertUnprocessable();

        $this->actingAs($admin)->postJson(route('iku.katalog.store'), $this->payload(['iku_id' => $iku2->id]))->assertCreated();
    }

    public function test_store_validation(): void
    {
        $tahunLain = TahunAnggaran::factory()->create(['tahun' => 2027]);
        $ikuLain = Iku::factory()->create(['tahun_anggaran_id' => $tahunLain->id]);
        $ikuDihapus = Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id]);
        $ikuDihapus->delete();
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.katalog.store'), [])
            ->assertJsonPath('errors.iku_id.0', 'Pilih IKU yang menaungi kegiatan ini.')
            ->assertJsonValidationErrors(['kode_kegiatan', 'nama_kegiatan']);
        // IKU dari tahun lain atau yang sudah dihapus tidak diterima.
        $this->actingAs($admin)->postJson(route('iku.katalog.store'), $this->payload(['iku_id' => $ikuLain->id]))
            ->assertJsonPath('errors.iku_id.0', 'IKU yang dipilih tidak ada pada tahun anggaran ini.');
        $this->actingAs($admin)->postJson(route('iku.katalog.store'), $this->payload(['iku_id' => $ikuDihapus->id]))
            ->assertJsonValidationErrors('iku_id');
        $this->actingAs($admin)->postJson(route('iku.katalog.store'), $this->payload(['kode_kegiatan' => str_repeat('K', 51)]))
            ->assertJsonValidationErrors('kode_kegiatan');
        $this->actingAs($admin)->postJson(route('iku.katalog.store'), $this->payload(['updated_at' => now()->toJSON()]))
            ->assertJsonValidationErrors('updated_at');
        $this->assertSame(0, KatalogKegiatan::count());
    }

    // ----------------------------------------------------------------------- ubah

    public function test_admin_updates_a_kegiatan_with_audit_diff_and_iku_is_locked(): void
    {
        $kegiatan = $this->kegiatan(['kode_kegiatan' => 'KEG-01', 'nama_kegiatan' => 'Lama', 'output' => 'O']);
        $iku2 = Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id]);
        $admin = $this->admin();

        $this->actingAs($admin)->putJson(route('iku.katalog.update', $kegiatan), [
            'iku_id' => $iku2->id, 'kode_kegiatan' => 'KEG-01', 'nama_kegiatan' => 'Baru', 'updated_at' => $kegiatan->updated_at->toJSON(),
        ])->assertUnprocessable()->assertJsonValidationErrors('iku_id');

        $this->actingAs($admin)->putJson(route('iku.katalog.update', $kegiatan), [
            'kode_kegiatan' => 'KEG-01', 'nama_kegiatan' => 'Baru', 'output' => '', 'updated_at' => $kegiatan->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $kegiatan->refresh();
        $this->assertSame('Baru', $kegiatan->nama_kegiatan);
        $this->assertNull($kegiatan->output);
        $this->assertSame($this->iku->id, $kegiatan->iku_id);

        $log = AuditLog::where('entitas_id', $kegiatan->id)->where('aksi', 'UPDATE')->firstOrFail();
        $this->assertSame('Lama', $log->payload_diff['sebelum']['nama_kegiatan']);
        $this->assertSame('Baru', $log->payload_diff['sesudah']['nama_kegiatan']);
        $this->assertArrayNotHasKey('kode_kegiatan', $log->payload_diff['sesudah'], 'hanya kolom yang berubah');
    }

    public function test_update_may_keep_its_code_but_not_take_a_sibling_code(): void
    {
        $a = $this->kegiatan(['kode_kegiatan' => 'A']);
        $b = $this->kegiatan(['kode_kegiatan' => 'B']);
        $admin = $this->admin();

        $this->actingAs($admin)->putJson(route('iku.katalog.update', $a), ['kode_kegiatan' => 'A', 'nama_kegiatan' => 'x', 'updated_at' => $a->updated_at->toJSON()])->assertOk();
        $this->actingAs($admin)->putJson(route('iku.katalog.update', $b), ['kode_kegiatan' => 'A', 'nama_kegiatan' => 'x', 'updated_at' => $b->updated_at->toJSON()])
            ->assertUnprocessable()->assertJsonValidationErrors('kode_kegiatan');
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $kegiatan = $this->kegiatan(['nama_kegiatan' => 'Awal']);
        $dilihat = $kegiatan->updated_at->toJSON();

        $this->travel(5)->seconds();
        $kegiatan->update(['nama_kegiatan' => 'Diubah orang lain']);

        $this->actingAs($this->admin())->putJson(route('iku.katalog.update', $kegiatan), ['kode_kegiatan' => 'X', 'nama_kegiatan' => 'Saya', 'updated_at' => $dilihat])
            ->assertConflict();

        $this->assertSame('Diubah orang lain', $kegiatan->fresh()->nama_kegiatan);
    }

    // ---------------------------------------------------------------------- hapus

    public function test_kegiatan_is_soft_deleted_and_audited(): void
    {
        $kegiatan = $this->kegiatan();

        $this->actingAs($this->admin())->deleteJson(route('iku.katalog.destroy', $kegiatan))->assertOk();

        $this->assertSoftDeleted($kegiatan);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $kegiatan->id, 'aksi' => 'DELETE']);
    }

    public function test_invalid_uuid_in_url_is_not_found(): void
    {
        $this->actingAs($this->admin())->deleteJson('/iku/katalog/bukan-uuid')->assertNotFound();
    }

    // ------------------------------------------------------------- tahun terkunci

    public function test_locked_year_rejects_every_write_but_allows_reading(): void
    {
        $kegiatan = $this->kegiatan(['nama_kegiatan' => 'Awal']);
        $dilihat = $kegiatan->updated_at->toJSON();
        $this->tahun->update(['terkunci' => true]);
        TahunAnggaranAktif::lupakanCache();
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.katalog.store'), $this->payload(['kode_kegiatan' => 'BARU']))
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_anggaran');
        $this->actingAs($admin)->putJson(route('iku.katalog.update', $kegiatan), ['kode_kegiatan' => 'X', 'nama_kegiatan' => 'Ubah', 'updated_at' => $dilihat])
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_anggaran');
        $this->actingAs($admin)->deleteJson(route('iku.katalog.destroy', $kegiatan))
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_anggaran');

        $this->assertSame('Awal', $kegiatan->fresh()->nama_kegiatan);
        $this->assertSame(1, KatalogKegiatan::count());
        $this->assertSame(0, AuditLog::count());

        $this->actingAs($admin)->get(route('iku.katalog.index'))->assertOk()->assertSee('terkunci')->assertDontSee('Tambah Kegiatan');
        $this->actingAs($admin)->getJson(route('iku.katalog.data'))->assertOk()->assertJsonCount(1, 'data');
    }
}
