<?php

namespace Tests\Feature\Iku;

use App\Models\Iku;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IkuTargetFormulaTest extends TestCase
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

    public function test_guest_is_redirected_and_pegawai_is_forbidden(): void
    {
        $this->get(route('iku.target-formula.index'))->assertRedirect(route('login'));

        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $this->actingAs($pegawai)->get(route('iku.target-formula.index'))->assertForbidden();
    }

    public function test_page_shows_header_and_selected_year_list_with_target(): void
    {
        $this->iku([
            'kode_iku' => 'IKU.UJI.01',
            'indikator_sasaran_program' => 'Indikator Uji Utama',
            'target' => 85,
        ]);
        $this->iku([
            'kode_iku' => 'IKU.UJI.02',
            'indikator_sasaran_program' => 'Indikator Desimal',
            'target' => 3.5,
        ]);

        $tahunLain = TahunAnggaran::factory()->create(['tahun' => 2027]);
        Iku::factory()->create([
            'tahun_anggaran_id' => $tahunLain->id,
            'kode_iku' => 'IKU.TAHUN.LAIN',
            'indikator_sasaran_program' => 'Tidak Boleh Tampil',
        ]);

        $this->actingAs($this->admin())->get(route('iku.target-formula.index'))
            ->assertOk()
            ->assertViewIs('iku.target-formula.index')
            ->assertSee('SPESIFIKASI TEKNIS & TRAYEKTORI RENSTRA')
            ->assertSee('Target & Formula Perhitungan IKU 2026')
            ->assertSee('Target & Formula IKU')
            ->assertSee('IKU.UJI.01')
            ->assertSee('Indikator Uji Utama')
            ->assertSee('2026: 85')
            ->assertSee('IKU.UJI.02')
            ->assertSee('2026: 3,5')
            ->assertDontSee('IKU.TAHUN.LAIN')
            ->assertDontSee('Tidak Boleh Tampil')
            ->assertSee('data-url-show="'.route('iku.daftar.show', ['iku' => '__ID__']).'"', false)
            ->assertSee('data-url-simulasi="'.route('iku.daftar.simulasi', ['iku' => '__ID__']).'"', false);
    }

    public function test_empty_year_shows_guidance_to_daftar_iku(): void
    {
        $this->actingAs($this->admin())->get(route('iku.target-formula.index'))
            ->assertOk()
            ->assertSee('Belum ada IKU untuk tahun anggaran 2026.')
            ->assertSee('Buka Daftar IKU');
    }

    public function test_show_returns_renstra_trajectory_baseline_and_verification_note(): void
    {
        $tahun2025 = TahunAnggaran::factory()->create(['tahun' => 2025]);
        $this->iku([
            'kode_iku' => 'IKU.UJI.TRAJEKTORI',
            'target' => 50,
            'realisasi' => 58,
            'catatan_verifikasi' => 'Catatan verifikasi uji',
        ])->update(['tahun_anggaran_id' => $tahun2025->id]);

        $iku2026 = $this->iku([
            'kode_iku' => 'IKU.UJI.TRAJEKTORI',
            'target' => 65,
            'realisasi' => 67.4,
            'deskripsi_pembilang' => 'Pembilang uji',
            'deskripsi_penyebut' => 'Penyebut uji',
            'catatan_verifikasi' => 'Catatan verifikasi uji',
        ]);

        foreach ([2027 => 72, 2028 => 79, 2029 => 85] as $tahun => $target) {
            $barisTahun = TahunAnggaran::factory()->create(['tahun' => $tahun]);
            Iku::factory()->create([
                'tahun_anggaran_id' => $barisTahun->id,
                'kelompok_indikator_id' => $iku2026->kelompok_indikator_id,
                'sasaran_indikator_id' => $iku2026->sasaran_indikator_id,
                'satuan_id' => $iku2026->satuan_id,
                'kode_iku' => 'IKU.UJI.TRAJEKTORI',
                'target' => $target,
            ]);
        }

        $respons = $this->actingAs($this->admin())->getJson(route('iku.daftar.show', $iku2026))
            ->assertOk()
            ->assertJsonPath('data.tahun_baseline', 2025)
            ->assertJsonPath('data.catatan_verifikasi', 'Catatan verifikasi uji')
            ->assertJsonPath('data.deskripsi_pembilang', 'Pembilang uji')
            ->assertJsonPath('data.deskripsi_penyebut', 'Penyebut uji')
            ->assertJsonCount(4, 'data.trajectory')
            ->assertJsonPath('data.trajectory.0.tahun', 2026)
            ->assertJsonPath('data.trajectory.0.aktif', true)
            ->assertJsonPath('data.trajectory.1.tahun', 2027)
            ->assertJsonPath('data.trajectory.1.aktif', false)
            ->assertJsonPath('data.trajectory.3.tahun', 2029);

        $this->assertEquals(58, $respons->json('data.baseline'));
    }
}
