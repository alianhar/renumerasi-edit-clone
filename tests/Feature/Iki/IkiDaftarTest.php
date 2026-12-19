<?php

namespace Tests\Feature\Iki;

use App\Enums\AktorIki;
use App\Models\Iki;
use App\Models\Iku;
use App\Models\SifatKomponen;
use App\Models\SubIki;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IkiDaftarTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    public function test_guest_and_pegawai_are_rejected(): void
    {
        $iki = Iki::factory()->create(['aktor' => AktorIki::Dosen->value]);
        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);

        $this->get(route('iki.index'))->assertRedirect(route('login'));
        $this->actingAs($pegawai)->get(route('iki.index'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('iki.data'))->assertForbidden();
        $this->actingAs($pegawai)->deleteJson(route('iki.destroy', $iki))->assertForbidden();
    }

    public function test_admin_can_create_view_and_simulate_iki(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iki.store'), [
            'aktor' => AktorIki::Dosen->value,
            'klaster' => 'Capaian SKP',
            'bobot' => '80',
            'punya_sub' => false,
            'kriteria' => 'Target SKP tahunan',
        ])->assertCreated();

        $iki = Iki::where('kode', 'IKI-1')->firstOrFail();

        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($admin)->getJson(route('iki.data'))->assertOk()->assertJsonCount(1, 'data');
        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()));

        $this->actingAs($admin)->postJson(route('iki.simulasi'), [
            'aktor' => AktorIki::Dosen->value,
            'klaster' => [$iki->id => 100],
        ])
            ->assertOk()
            ->assertJsonPath('data.skor_skp', 80)
            ->assertJsonPath('data.total_skor', 80);
    }

    public function test_iki_form_exposes_and_saves_tier_descriptions(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('iki.create', ['aktor' => AktorIki::Dosen->value]))
            ->assertOk()
            ->assertSee('name="deskripsi_pengukuran_1"', false)
            ->assertSee('name="deskripsi_pengukuran_3"', false);

        $this->actingAs($admin)->postJson(route('iki.store'), [
            'aktor' => AktorIki::Dosen->value,
            'klaster' => 'Produktivitas Akademik',
            'bobot' => '20',
            'label_pengukuran_1' => 'Tingkat pertama',
            'deskripsi_pengukuran_1' => 'Uraian khusus tingkat pertama.',
            'skor_pengukuran_1' => '15',
        ])->assertCreated();

        $iki = Iki::where('aktor', AktorIki::Dosen->value)->firstOrFail();
        $this->assertSame('Uraian khusus tingkat pertama.', $iki->deskripsi_pengukuran_1);
    }

    public function test_iki_with_active_sub_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $iki = Iki::factory()->create(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-2', 'bobot' => '20']);
        SubIki::factory()->create(['iki_id' => $iki->id, 'aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-2A', 'bobot' => '10']);

        $this->actingAs($admin)->deleteJson(route('iki.destroy', $iki))
            ->assertUnprocessable();
        $this->assertNotSoftDeleted($iki);
    }

    public function test_daftar_data_exposes_kode_iku_ringkas_and_sifat_komponen_fallback(): void
    {
        $admin = $this->admin();
        $sifatWajib = SifatKomponen::factory()->create(['nama_komponen' => 'Wajib']);
        $iki = Iki::factory()->create([
            'aktor' => AktorIki::Dosen->value,
            'kode' => 'IKI-2',
            'bobot' => '20',
            'sifat_komponen_id' => $sifatWajib->id,
        ]);
        SubIki::factory()->create([
            'iki_id' => $iki->id,
            'aktor' => AktorIki::Dosen->value,
            'kode' => 'IKI-2A',
            'bobot' => '10',
            'sifat_komponen_id' => null,
        ]);

        $ikus = collect(['IKU.UINSU.01', 'IKU.UINSU.02', 'IKU.UINSU.03', 'IKU.UINSU.05'])
            ->map(fn (string $kode) => Iku::factory()->create(['kode_iku' => $kode]));
        $iki->iku()->sync($ikus->pluck('id')->all());

        $this->actingAs($admin)->getJson(route('iki.data', ['aktor' => AktorIki::Dosen->value]))
            ->assertOk()
            ->assertJsonPath('data.0.kode_iku_ringkas', 'IKU.UINSU.01-03 & 05')
            ->assertJsonPath('data.0.kode_iku', ['IKU.UINSU.01', 'IKU.UINSU.02', 'IKU.UINSU.03', 'IKU.UINSU.05'])
            ->assertJsonPath('data.0.sifat_komponen', 'Wajib');
    }

    public function test_store_iki_falls_back_skor_pengukuran_from_max_without_overwriting_explicit_skor(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iki.store'), [
            'aktor' => AktorIki::Tendik->value,
            'klaster' => 'Kedisiplinan & Layanan',
            'bobot' => '30',
            'kriteria' => 'Kriteria gabungan',
            'label_pengukuran_1' => 'Tinggi',
            'nilai_pengukuran_1_min' => '20',
            'nilai_pengukuran_1_max' => '30',
            'skor_pengukuran_1' => '',
            'label_pengukuran_2' => 'Sedang',
            'nilai_pengukuran_2_min' => '10',
            'nilai_pengukuran_2_max' => '25',
            'skor_pengukuran_2' => '15',
        ])->assertCreated();

        $iki = Iki::where('aktor', AktorIki::Tendik->value)->firstOrFail();
        $this->assertSame('30.00', $iki->skor_pengukuran_1);
        $this->assertSame('15.00', $iki->skor_pengukuran_2);
        $this->assertSame('Tinggi', $iki->deskripsi_pengukuran_1);
    }

    public function test_store_sub_iki_via_iki_store_is_rejected_for_tendik(): void
    {
        $admin = $this->admin();
        $tendik = Iki::factory()->create(['aktor' => AktorIki::Tendik->value, 'kode' => 'IKI-2', 'bobot' => '30']);

        $this->actingAs($admin)->postJson(route('iki.store'), [
            'aktor' => AktorIki::Tendik->value,
            'parent_iki_id' => $tendik->id,
            'klaster' => 'Sub Tendik',
            'kriteria' => 'Kriteria',
            'bobot' => '10',
        ])->assertUnprocessable()->assertJsonValidationErrors('parent_iki_id');
    }

    public function test_iki_dosen_and_tendik_pages_render_separate_views_and_access_control(): void
    {
        $admin = $this->admin();
        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);

        $this->get(route('iki.dosen.index'))->assertRedirect(route('login'));
        $this->get(route('iki.tendik.index'))->assertRedirect(route('login'));
        $this->actingAs($pegawai)->get(route('iki.dosen.index'))->assertForbidden();
        $this->actingAs($pegawai)->get(route('iki.tendik.index'))->assertForbidden();

        Iki::factory()->create(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-1', 'bobot' => '80']);
        Iki::factory()->create(['aktor' => AktorIki::Tendik->value, 'kode' => 'IKI-1', 'bobot' => '80']);
        Iki::factory()->create(['aktor' => AktorIki::Tendik->value, 'kode' => 'IKI-2', 'bobot' => '30']);

        $this->actingAs($admin)->get(route('iki.dosen.index'))
            ->assertOk()
            ->assertSee('Struktur Indikator Kinerja Individu (IKI) Dosen')
            ->assertSee('Total Klaster &amp; Sub-IKI', false);

        $this->actingAs($admin)->get(route('iki.tendik.index'))
            ->assertOk()
            ->assertSee('Struktur Indikator Kinerja Individu (IKI) Tenaga Kependidikan')
            ->assertSee('Bobot Disiplin &amp; Layanan', false)
            ->assertSee('IKI-T1')
            ->assertSee('IKI-T2');

        $this->actingAs($admin)->getJson(route('iki.data', ['aktor' => AktorIki::Tendik->value]))
            ->assertOk()
            ->assertJsonPath('data.0.kode', 'IKI-1')
            ->assertJsonPath('data.0.kode_tampil', 'IKI-T1')
            ->assertJsonPath('data.1.kode_tampil', 'IKI-T2')
            ->assertJsonPath('meta.stats.bobot_skp', 80)
            ->assertJsonPath('meta.stats.bobot_layanan', 30);
    }

    public function test_simulasi_recognizes_iki_t1_as_skp_component(): void
    {
        $admin = $this->admin();
        $skp = Iki::factory()->create(['aktor' => AktorIki::Tendik->value, 'kode' => 'IKI-T1', 'bobot' => '80']);

        $this->actingAs($admin)->postJson(route('iki.simulasi'), [
            'aktor' => AktorIki::Tendik->value,
            'klaster' => [$skp->id => 100],
        ])
            ->assertOk()
            ->assertJsonPath('data.skor_skp', 80)
            ->assertJsonPath('data.skor_insentif', 0)
            ->assertJsonPath('data.total_skor', 80)
            ->assertJsonPath('data.klaster.0.kode_tampil', 'IKI-T1');
    }
}
