<?php

namespace Tests\Feature\Iku;

use App\Models\AuditLog;
use App\Models\Iku;
use App\Models\IkuUnitKerja;
use App\Models\TahunAnggaran;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IkuUnitKerjaTest extends TestCase
{
    use RefreshDatabase;

    private TahunAnggaran $tahun;

    private Iku $iku;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tahun = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        $this->iku = Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id, 'kode_iku' => 'IKU.UJI.01', 'polaritas' => 'naik']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    private function baris(array $atribut = [], ?Iku $iku = null): IkuUnitKerja
    {
        return IkuUnitKerja::factory()->create(['iku_id' => ($iku ?? $this->iku)->id, ...$atribut]);
    }

    // ------------------------------------------------------------------ otorisasi

    public function test_guest_is_redirected_or_rejected(): void
    {
        $baris = $this->baris();

        $this->get(route('iku.unit.index', $this->iku))->assertRedirect(route('login'));
        $this->getJson(route('iku.unit.data', $this->iku))->assertUnauthorized();
        $this->postJson(route('iku.unit.store', $this->iku), [])->assertUnauthorized();
        $this->deleteJson(route('iku.unit.destroy', [$this->iku, $baris]))->assertUnauthorized();
    }

    public function test_pegawai_is_forbidden_on_every_route(): void
    {
        $baris = $this->baris();
        $unit = UnitKerja::factory()->create();
        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);

        $this->actingAs($pegawai)->get(route('iku.unit.index', $this->iku))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('iku.unit.data', $this->iku))->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('iku.unit.store', $this->iku), ['unit_kerja_id' => $unit->id])->assertForbidden();
        $this->actingAs($pegawai)->putJson(route('iku.unit.update', [$this->iku, $baris]), ['target' => 1, 'updated_at' => $baris->updated_at->toJSON()])->assertForbidden();
        $this->actingAs($pegawai)->deleteJson(route('iku.unit.destroy', [$this->iku, $baris]))->assertForbidden();

        $this->assertSame(1, IkuUnitKerja::count());
    }

    // --------------------------------------------------------------------- daftar

    public function test_page_and_data_render_for_admin(): void
    {
        $this->baris(['target' => 10, 'realisasi' => 8]);

        $this->actingAs($this->admin())->get(route('iku.unit.index', $this->iku))
            ->assertOk()
            ->assertViewIs('iku.unit.index')
            ->assertSee('IKU.UJI.01')
            ->assertSee('Tambah Unit Kerja');

        $this->actingAs($this->admin())->getJson(route('iku.unit.data', $this->iku))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [['id', 'unit_kerja_id', 'sub_komponen', 'nama_unit', 'target', 'realisasi', 'capaian', 'catatan', 'updated_at']]])
            ->assertJsonPath('data.0.capaian', 80);
    }

    public function test_capaian_per_unit_follows_the_polarity_of_the_iku(): void
    {
        $turun = Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id, 'polaritas' => 'turun']);
        $this->baris(['target' => 6, 'realisasi' => 8], $turun);

        $this->actingAs($this->admin())->getJson(route('iku.unit.data', $turun))->assertJsonPath('data.0.capaian', 75);
    }

    public function test_data_only_lists_rows_of_this_iku_and_query_count_is_flat(): void
    {
        $lain = Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id]);
        $this->baris();
        $this->baris([], $lain);
        $admin = $this->admin();

        $this->actingAs($admin)->getJson(route('iku.unit.data', $this->iku))->assertJsonCount(1, 'data'); // memanaskan cache
        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('iku.unit.data', $this->iku))->assertOk();
        $sedikit = count(DB::getQueryLog());

        IkuUnitKerja::factory()->count(15)->create(['iku_id' => $this->iku->id]);
        DB::flushQueryLog();
        $this->actingAs($admin)->getJson(route('iku.unit.data', $this->iku))->assertJsonCount(16, 'data');

        $this->assertSame($sedikit, count(DB::getQueryLog()));
    }

    // --------------------------------------------------------------------- tambah

    public function test_admin_adds_a_unit_target_and_it_is_audited(): void
    {
        $unit = UnitKerja::factory()->create(['nama_unit' => 'Biro Uji']);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.unit.store', $this->iku), [
            'unit_kerja_id' => $unit->id, 'target' => '85', 'realisasi' => '', 'catatan' => '  Catatan unit  ',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Target unit kerja "Biro Uji" berhasil ditambahkan.');

        $baris = IkuUnitKerja::where('iku_id', $this->iku->id)->firstOrFail();
        $this->assertSame($unit->id, $baris->unit_kerja_id);
        $this->assertSame('85.0000', $baris->target);
        $this->assertNull($baris->realisasi);
        $this->assertSame('Catatan unit', $baris->catatan);

        $log = AuditLog::where('entitas_id', $baris->id)->firstOrFail();
        $this->assertSame('CREATE', $log->aksi);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($unit->id, $log->payload_diff['sesudah']['unit_kerja_id']);
    }

    public function test_same_unit_cannot_be_added_twice_to_one_iku_but_may_join_another(): void
    {
        $unit = UnitKerja::factory()->create();
        $lain = Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id]);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.unit.store', $this->iku), ['unit_kerja_id' => $unit->id])->assertCreated();
        $this->actingAs($admin)->postJson(route('iku.unit.store', $this->iku), ['unit_kerja_id' => $unit->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.unit_kerja_id.0', 'Unit kerja ini sudah punya target untuk IKU ini. Ubah barisnya di daftar.');
        $this->actingAs($admin)->postJson(route('iku.unit.store', $lain), ['unit_kerja_id' => $unit->id])->assertCreated();

        $this->assertSame(1, IkuUnitKerja::where('iku_id', $this->iku->id)->count());
    }

    public function test_store_validation(): void
    {
        $dihapus = UnitKerja::factory()->create();
        $dihapus->delete();
        $unit = UnitKerja::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.unit.store', $this->iku), [])
            ->assertJsonPath('errors.unit_kerja_id.0', 'Pilih unit kerja.');
        $this->actingAs($admin)->postJson(route('iku.unit.store', $this->iku), ['unit_kerja_id' => $dihapus->id])
            ->assertJsonValidationErrors('unit_kerja_id');
        $this->actingAs($admin)->postJson(route('iku.unit.store', $this->iku), ['unit_kerja_id' => $unit->id, 'target' => 'abc'])
            ->assertJsonPath('errors.target.0', 'Target harus berupa angka, misalnya 85 atau 3,5.');
        $this->actingAs($admin)->postJson(route('iku.unit.store', $this->iku), ['unit_kerja_id' => $unit->id, 'realisasi' => -1])
            ->assertJsonPath('errors.realisasi.0', 'Realisasi tidak boleh negatif.');
        $this->actingAs($admin)->postJson(route('iku.unit.store', $this->iku), ['unit_kerja_id' => $unit->id, 'updated_at' => now()->toJSON()])
            ->assertJsonValidationErrors('updated_at');
        $this->assertSame(0, IkuUnitKerja::count());
    }

    // ----------------------------------------------------------------------- ubah

    public function test_admin_updates_target_and_realisasi_with_audit_diff(): void
    {
        $baris = $this->baris(['target' => 10, 'realisasi' => 4, 'catatan' => null]);

        $this->actingAs($this->admin())->putJson(route('iku.unit.update', [$this->iku, $baris]), [
            'target' => '12', 'realisasi' => '9', 'catatan' => 'Direvisi', 'updated_at' => $baris->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $baris->refresh();
        $this->assertSame('12.0000', $baris->target);
        $this->assertSame('9.0000', $baris->realisasi);

        $log = AuditLog::where('entitas_id', $baris->id)->where('aksi', 'UPDATE')->firstOrFail();
        $this->assertSame('10.0000', $log->payload_diff['sebelum']['target']);
        $this->assertSame('12.0000', $log->payload_diff['sesudah']['target']);
        $this->assertArrayNotHasKey('unit_kerja_id', $log->payload_diff['sesudah'], 'hanya kolom yang berubah');
    }

    public function test_unit_cannot_be_changed_on_update(): void
    {
        $baris = $this->baris();
        $lain = UnitKerja::factory()->create();

        $this->actingAs($this->admin())->putJson(route('iku.unit.update', [$this->iku, $baris]), [
            'unit_kerja_id' => $lain->id, 'target' => 1, 'updated_at' => $baris->updated_at->toJSON(),
        ])->assertUnprocessable()->assertJsonValidationErrors('unit_kerja_id');
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $baris = $this->baris(['target' => 10]);
        $dilihat = $baris->updated_at->toJSON();

        $this->travel(5)->seconds();
        $baris->update(['target' => 50]);

        $this->actingAs($this->admin())->putJson(route('iku.unit.update', [$this->iku, $baris]), ['target' => 1, 'updated_at' => $dilihat])
            ->assertConflict();

        $this->assertSame('50.0000', $baris->fresh()->target);
    }

    // ---------------------------------------------------------------------- hapus

    public function test_admin_removes_a_unit_row_with_audit(): void
    {
        $baris = $this->baris();

        $this->actingAs($this->admin())->deleteJson(route('iku.unit.destroy', [$this->iku, $baris]))->assertOk();

        $this->assertDatabaseMissing('iku_unit_kerja', ['id' => $baris->id]);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $baris->id, 'aksi' => 'DELETE']);
    }

    public function test_a_row_of_another_iku_cannot_be_touched_through_this_iku(): void
    {
        $lain = Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id]);
        $milikLain = $this->baris(['target' => 10], $lain);
        $admin = $this->admin();

        $this->actingAs($admin)->putJson(route('iku.unit.update', [$this->iku, $milikLain]), ['target' => 99, 'updated_at' => $milikLain->updated_at->toJSON()])->assertNotFound();
        $this->actingAs($admin)->deleteJson(route('iku.unit.destroy', [$this->iku, $milikLain]))->assertNotFound();

        $this->assertSame('10.0000', $milikLain->fresh()->target);
        $this->assertDatabaseHas('iku_unit_kerja', ['id' => $milikLain->id]);
    }

    public function test_deleted_iku_has_no_unit_page(): void
    {
        $this->iku->delete();

        $this->actingAs($this->admin())->get(route('iku.unit.index', $this->iku->id))->assertNotFound();
    }

    // ------------------------------------------------------------- tahun terkunci

    public function test_locked_year_rejects_every_write_but_allows_reading(): void
    {
        $baris = $this->baris(['target' => 10]);
        $dilihat = $baris->updated_at->toJSON();
        $unit = UnitKerja::factory()->create();
        $this->tahun->update(['terkunci' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.unit.store', $this->iku), ['unit_kerja_id' => $unit->id])
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_anggaran');
        $this->actingAs($admin)->putJson(route('iku.unit.update', [$this->iku, $baris]), ['target' => 99, 'updated_at' => $dilihat])
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_anggaran');
        $this->actingAs($admin)->deleteJson(route('iku.unit.destroy', [$this->iku, $baris]))
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_anggaran');

        $this->assertSame('10.0000', $baris->fresh()->target);
        $this->assertSame(1, IkuUnitKerja::count());
        $this->assertSame(0, AuditLog::count());

        $this->actingAs($admin)->get(route('iku.unit.index', $this->iku))->assertOk()->assertSee('terkunci')->assertDontSee('Tambah Unit Kerja');
        $this->actingAs($admin)->getJson(route('iku.unit.data', $this->iku))->assertOk()->assertJsonCount(1, 'data');
    }
}
