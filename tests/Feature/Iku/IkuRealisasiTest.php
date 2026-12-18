<?php

namespace Tests\Feature\Iku;

use App\Models\AuditLog;
use App\Models\Iku;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IkuRealisasiTest extends TestCase
{
    use RefreshDatabase;

    private TahunAnggaran $tahun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tahun = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    private function iku(array $atribut = []): Iku
    {
        return Iku::factory()->create(['tahun_anggaran_id' => $this->tahun->id, ...$atribut]);
    }

    // ------------------------------------------------------------------ otorisasi

    public function test_guest_and_pegawai_cannot_simulate_or_save(): void
    {
        $iku = $this->iku(['target' => 10]);
        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);

        $this->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => 5])->assertUnauthorized();
        $this->putJson(route('iku.daftar.realisasi', $iku), ['realisasi' => 5, 'updated_at' => $iku->updated_at->toJSON()])->assertUnauthorized();
        $this->actingAs($pegawai)->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => 5])->assertForbidden();
        $this->actingAs($pegawai)->putJson(route('iku.daftar.realisasi', $iku), ['realisasi' => 5, 'updated_at' => $iku->updated_at->toJSON()])->assertForbidden();

        $this->assertNull($iku->fresh()->realisasi);
    }

    // ------------------------------------------------------------------- simulasi

    public function test_simulation_uses_higher_is_better_formula_and_saves_nothing(): void
    {
        $iku = $this->iku(['target' => 10, 'polaritas' => 'naik']);
        $diubahPada = $iku->updated_at->toJSON();

        $this->actingAs($this->admin())->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => '8'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.capaian', 80)
            ->assertJsonPath('data.target_dari_skenario', false)
            ->assertJsonPath('data.rumus', 'Capaian = Realisasi ÷ Target × 100%');

        $this->assertNull($iku->fresh()->realisasi, 'simulasi tidak boleh menyimpan realisasi');
        $this->assertSame($diubahPada, $iku->fresh()->updated_at->toJSON());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_simulation_uses_lower_is_better_formula(): void
    {
        $iku = $this->iku(['target' => 6, 'polaritas' => 'turun']);

        $this->actingAs($this->admin())->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => 8])
            ->assertOk()->assertJsonPath('data.capaian', 75);
        $this->actingAs($this->admin())->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => 3])
            ->assertOk()->assertJsonPath('data.capaian', 200);
    }

    public function test_simulation_accepts_a_what_if_target(): void
    {
        $iku = $this->iku(['target' => 10]);

        $this->actingAs($this->admin())->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => 8, 'target' => 20])
            ->assertOk()
            ->assertJsonPath('data.capaian', 40)
            ->assertJsonPath('data.target_dari_skenario', true);

        $this->assertSame('10.0000', $iku->fresh()->target, 'target asli tidak berubah');
    }

    public function test_simulation_without_any_target_cannot_be_calculated(): void
    {
        $iku = $this->iku(['target' => null]);

        $this->actingAs($this->admin())->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => 8])
            ->assertOk()->assertJsonPath('data.capaian', null);
        $this->actingAs($this->admin())->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => 8, 'target' => 16])
            ->assertOk()->assertJsonPath('data.capaian', 50);
    }

    public function test_simulation_is_allowed_in_a_locked_year_and_warns_about_adjustment_formulas(): void
    {
        $iku = $this->iku(['target' => 10, 'formula_perhitungan' => '(Realisasi / Target) x 100% (dengan penyesuaian insentif/disinsentif)']);
        $this->tahun->update(['terkunci' => true]);

        $this->actingAs($this->admin())->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => 5])
            ->assertOk()
            ->assertJsonPath('data.capaian', 50)
            ->assertJsonPath('data.catatan_rumus', fn ($catatan) => str_contains($catatan, 'penyesuaian'));
    }

    public function test_simulation_validation_messages_are_in_indonesian(): void
    {
        $iku = $this->iku(['target' => 10]);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iku.daftar.simulasi', $iku), [])
            ->assertUnprocessable()->assertJsonPath('errors.realisasi.0', 'Isi angka realisasi yang ingin dihitung.');
        $this->actingAs($admin)->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => 'abc'])
            ->assertJsonPath('errors.realisasi.0', 'Realisasi harus berupa angka, misalnya 85 atau 3,5.');
        $this->actingAs($admin)->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => -1])
            ->assertJsonPath('errors.realisasi.0', 'Realisasi tidak boleh negatif.');
        $this->actingAs($admin)->postJson(route('iku.daftar.simulasi', $iku), ['realisasi' => 1, 'target' => -5])
            ->assertJsonPath('errors.target.0', 'Target simulasi tidak boleh negatif.');
    }

    // --------------------------------------------------------------------- simpan

    public function test_saving_realisasi_updates_the_iku_and_audits_before_and_after(): void
    {
        $iku = $this->iku(['target' => 10, 'realisasi' => 4, 'catatan' => 'lama']);
        $admin = $this->admin();

        $this->actingAs($admin)->putJson(route('iku.daftar.realisasi', $iku), [
            'realisasi' => '8.5',
            'catatan' => '  Triwulan II  ',
            'updated_at' => $iku->updated_at->toJSON(),
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.capaian', 85)
            ->assertJsonPath('data.realisasi', '8.5000');

        $iku->refresh();
        $this->assertSame('8.5000', $iku->realisasi);
        $this->assertSame('Triwulan II', $iku->catatan);

        $log = AuditLog::where('entitas_id', $iku->id)->firstOrFail();
        $this->assertSame('UPDATE', $log->aksi);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('4.0000', $log->payload_diff['sebelum']['realisasi']);
        $this->assertSame('8.5000', $log->payload_diff['sesudah']['realisasi']);
        $this->assertSame('Triwulan II', $log->payload_diff['sesudah']['catatan']);
    }

    public function test_empty_realisasi_clears_the_saved_value(): void
    {
        $iku = $this->iku(['target' => 10, 'realisasi' => 4]);

        $this->actingAs($this->admin())->putJson(route('iku.daftar.realisasi', $iku), [
            'realisasi' => '', 'catatan' => '', 'updated_at' => $iku->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('data.capaian', null);

        $this->assertNull($iku->fresh()->realisasi);
        $this->assertNull($iku->fresh()->catatan);
    }

    public function test_saved_realisasi_shows_up_in_the_list_with_its_capaian(): void
    {
        $iku = $this->iku(['kode_iku' => 'IKU.UJI.01', 'target' => 6, 'polaritas' => 'turun']);

        $this->actingAs($this->admin())->putJson(route('iku.daftar.realisasi', $iku), [
            'realisasi' => '8', 'updated_at' => $iku->updated_at->toJSON(),
        ])->assertOk();

        $baris = collect($this->actingAs($this->admin())->getJson(route('iku.daftar.data'))->json('data'))->firstWhere('kode_iku', 'IKU.UJI.01');
        $this->assertSame('8.0000', $baris['realisasi']);
        $this->assertEquals(75, $baris['capaian']);
    }

    public function test_saving_with_stale_updated_at_is_rejected_with_409(): void
    {
        $iku = $this->iku(['target' => 10]);
        $dilihat = $iku->updated_at->toJSON();

        $this->travel(5)->seconds();
        $iku->update(['indikator_sasaran_program' => 'Diubah orang lain']);

        $this->actingAs($this->admin())->putJson(route('iku.daftar.realisasi', $iku), ['realisasi' => '5', 'updated_at' => $dilihat])
            ->assertConflict()->assertJsonPath('success', false);

        $this->assertNull($iku->fresh()->realisasi);
    }

    public function test_locked_year_rejects_saving_realisasi(): void
    {
        $iku = $this->iku(['target' => 10]);
        $dilihat = $iku->updated_at->toJSON();
        $this->tahun->update(['terkunci' => true]);

        $this->actingAs($this->admin())->putJson(route('iku.daftar.realisasi', $iku), ['realisasi' => '5', 'updated_at' => $dilihat])
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_anggaran');

        $this->assertNull($iku->fresh()->realisasi);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_saving_validates_input(): void
    {
        $iku = $this->iku(['target' => 10]);
        $admin = $this->admin();
        $dilihat = $iku->updated_at->toJSON();

        $this->actingAs($admin)->putJson(route('iku.daftar.realisasi', $iku), ['realisasi' => 'abc', 'updated_at' => $dilihat])
            ->assertJsonPath('errors.realisasi.0', 'Realisasi harus berupa angka, misalnya 85 atau 3,5.');
        $this->actingAs($admin)->putJson(route('iku.daftar.realisasi', $iku), ['realisasi' => -3, 'updated_at' => $dilihat])
            ->assertJsonValidationErrors('realisasi');
        $this->actingAs($admin)->putJson(route('iku.daftar.realisasi', $iku), ['realisasi' => 3])
            ->assertJsonValidationErrors('updated_at');
        $this->assertNull($iku->fresh()->realisasi);
    }
}
