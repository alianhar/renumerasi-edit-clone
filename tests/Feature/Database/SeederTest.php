<?php

namespace Tests\Feature\Database;

use App\Enums\AktorIki;
use App\Enums\LevelPic;
use App\Enums\Polaritas;
use App\Models\AppSetting;
use App\Models\GradeRemunerasi;
use App\Models\Iki;
use App\Models\IkiIku;
use App\Models\Iku;
use App\Models\IkuJabatan;
use App\Models\IkuUnitKerja;
use App\Models\Jabatan;
use App\Models\JenisKepegawaian;
use App\Models\KategoriPegawai;
use App\Models\KelompokIndikator;
use App\Models\PangkatGolongan;
use App\Models\SasaranIndikator;
use App\Models\Satuan;
use App\Models\SifatKomponen;
use App\Models\SubIki;
use App\Models\TahunAnggaran;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\TahunAnggaranAktif;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_reference_data_counts_match_the_documents(): void
    {
        $this->assertSame(4, TahunAnggaran::count());
        $this->assertSame(18, UnitKerja::count());
        $this->assertSame(13, PangkatGolongan::count());
        $this->assertSame(79, Satuan::count());
        $this->assertSame(3, JenisKepegawaian::count());
        $this->assertSame(2, KategoriPegawai::count());
        $this->assertSame(3, KelompokIndikator::count());
        $this->assertSame(21, SasaranIndikator::count());
        $this->assertSame(6, SifatKomponen::count());
        $this->assertSame(160, Iku::count(), '40 IKU x 4 tahun anggaran');
        $this->assertSame(5, Iki::where('aktor', AktorIki::Dosen)->count());
        $this->assertSame(5, Iki::where('aktor', AktorIki::Tendik)->count());
        $this->assertSame(6, SubIki::count());
    }

    public function test_every_year_has_all_forty_iku(): void
    {
        foreach (TahunAnggaran::all() as $tahun) {
            $this->assertSame(40, $tahun->iku()->count(), "tahun {$tahun->tahun}");
        }

        $this->assertTrue(TahunAnggaran::where('tahun', 2026)->value('aktif'));
        $this->assertSame(1, TahunAnggaran::where('aktif', true)->count());
    }

    public function test_iku_targets_are_parsed_exactly(): void
    {
        $this->assertSame('200269125000.0000', $this->iku('IKU.UINSU.02', 2029)->target);
        $this->assertSame('3.5000', $this->iku('IKU.UINSU.06', 2026)->target);
        $this->assertSame('1450.0000', $this->iku('IKU.UINSU.20', 2029)->target);
        $this->assertSame('82.0000', $this->iku('IKU.UINSU.34', 2026)->target);
    }

    public function test_lower_is_better_iku_have_turun_polarity(): void
    {
        $this->assertSame(Polaritas::Turun, $this->iku('IKU.UINSU.27', 2026)->polaritas);
        $this->assertSame(Polaritas::Turun, $this->iku('IKU.UINSU.39', 2026)->polaritas);
        $this->assertSame(Polaritas::Naik, $this->iku('IKU.UINSU.01', 2026)->polaritas);
        $this->assertSame(2, Iku::where('polaritas', Polaritas::Turun)->distinct()->count('kode_iku'));
    }

    public function test_iku_has_pic_on_three_levels(): void
    {
        $iku = $this->iku('IKU.UINSU.01', 2026);
        $pic1 = $iku->jabatanPic()->wherePivot('level_pic', LevelPic::Pic1->value)->pluck('nama_jabatan');

        $this->assertSame(['Wakil Rektor I Bidang Akademik Dan Kerjasama'], $pic1->all());
        $this->assertSame(
            [1, 2, 3],
            IkuJabatan::where('iku_id', $iku->id)->distinct()->orderBy('level_pic')->pluck('level_pic')
                ->map(fn (LevelPic $l) => $l->value)->all(),
        );
        $this->assertGreaterThan(0, $iku->sumberSistem()->count());
    }

    public function test_sasaran_indikator_belongs_to_the_same_kelompok_as_its_iku(): void
    {
        // Sasaran "Jumlah pendapatan PNBP operasional" hadir di dua kelompok berbeda (masing-masing punya baris sasaran sendiri).
        $daftar = Iku::whereIn('kode_iku', ['IKU.UINSU.02', 'IKU.UINSU.03'])
            ->whereHas('tahunAnggaran', fn ($q) => $q->where('tahun', 2026))
            ->with(['kelompokIndikator:id,nama', 'sasaranIndikator:id,kelompok_indikator_id,nama'])
            ->get()
            ->keyBy('kode_iku');

        $this->assertSame('Kontrak Kinerja (KK - Kemenkeu)', $daftar['IKU.UINSU.02']->kelompokIndikator->nama);
        $this->assertSame('Kontrak Kinerja Institusional (KI - UINSU)', $daftar['IKU.UINSU.03']->kelompokIndikator->nama);
        $this->assertSame($daftar['IKU.UINSU.02']->kelompok_indikator_id, $daftar['IKU.UINSU.02']->sasaranIndikator->kelompok_indikator_id);
        $this->assertSame($daftar['IKU.UINSU.03']->kelompok_indikator_id, $daftar['IKU.UINSU.03']->sasaranIndikator->kelompok_indikator_id);
        $this->assertNotSame($daftar['IKU.UINSU.02']->sasaran_indikator_id, $daftar['IKU.UINSU.03']->sasaran_indikator_id);
    }

    public function test_iki_tiers_are_stored_in_pengukuran_columns(): void
    {
        $tendikIki2 = Iki::where('kode', 'IKI-2')->where('aktor', AktorIki::Tendik)->firstOrFail();

        $this->assertSame('40.00', $tendikIki2->bobot);
        $this->assertSame('Wajib', $tendikIki2->sifatKomponen->nama_komponen);
        $this->assertSame(0, $tendikIki2->subIki()->count());
        $this->assertSame(['40.00', '26.67', '13.33'], [
            $tendikIki2->skor_pengukuran_1, $tendikIki2->skor_pengukuran_2, $tendikIki2->skor_pengukuran_3,
        ]);
        $this->assertSame($tendikIki2->label_pengukuran_1, $tendikIki2->deskripsi_pengukuran_1);
        $this->assertSame('80.0000', $tendikIki2->nilai_pengukuran_1_min);
        $this->assertSame('69.9900', $tendikIki2->nilai_pengukuran_3_max);

        $dosenIki3a = SubIki::where('kode', 'IKI-3A')->firstOrFail();
        $this->assertSame($dosenIki3a->label_pengukuran_1, $dosenIki3a->deskripsi_pengukuran_1);

        $iki1 = Iki::where('aktor', AktorIki::Dosen)->where('kode', 'IKI-1')->firstOrFail();
        $this->assertSame('106.67', $iki1->bobot);
        $this->assertSame('Wajib Dasar', $iki1->sifatKomponen->nama_komponen);
        $this->assertSame(200.0, round((float) Iki::where('aktor', AktorIki::Dosen)->sum('bobot'), 2));
        $this->assertSame(200.0, round((float) Iki::where('aktor', AktorIki::Tendik)->sum('bobot'), 2));

        $dosenIki2 = Iki::where('aktor', AktorIki::Dosen)->where('kode', 'IKI-2')->firstOrFail();
        $this->assertSame('26.67', $dosenIki2->bobot);
        $this->assertSame(26.67, round((float) SubIki::where('iki_id', $dosenIki2->id)->sum('bobot'), 2));
    }

    public function test_iki_is_mapped_to_iku_in_every_year(): void
    {
        $iki = Iki::where('aktor', AktorIki::Tendik)->where('kode', 'IKI-3')->firstOrFail();

        // IKU.UINSU.24 dan 25 x 4 tahun.
        $this->assertSame(8, IkiIku::where('iki_id', $iki->id)->count());
    }

    public function test_remunerasi_seed_uses_unified_jabatan_master_and_global_settings(): void
    {
        $setting = AppSetting::where('setting_key', AppSetting::GLOBAL_KEY)->firstOrFail();
        $this->assertNull($setting->pir);
        $this->assertSame('200.00', $setting->p2_plafon_persen);
        $this->assertSame(7, GradeRemunerasi::count());
        $this->assertSame(4, Jabatan::whereNotNull('jv')->count());
        $this->assertSame('3000.0000', Jabatan::where('nama_jabatan', 'Rektor')->value('jv'));
        $this->assertSame('Grade 17', Jabatan::where('nama_jabatan', 'Rektor')->firstOrFail()->gradeRemunerasi->nama);
        $this->assertSame(6, Jabatan::where('klasifikasi', 'STRUKTURAL')->count());
        $this->assertSame(0, Jabatan::whereNotNull('klasifikasi')->whereNotIn('klasifikasi', ['STRUKTURAL', 'FUNGSIONAL'])->count());
        $this->assertFalse(Schema::hasColumn('rubrik_remunerasi', 'pir'));
    }

    public function test_jenis_dan_kategori_pegawai_are_seeded(): void
    {
        $this->assertEqualsCanonicalizing(['PNS', 'P3K', 'Non-PNS'], JenisKepegawaian::pluck('nama')->all());
        $this->assertEqualsCanonicalizing(['Dosen', 'Tendik'], KategoriPegawai::pluck('nama')->all());
    }

    public function test_satuan_reference_uses_standard_units_and_keeps_iku_units(): void
    {
        $this->assertSame('Satuan massa 1.000 gram.', Satuan::where('nama_satuan', 'Kilogram (kg)')->value('keterangan'));
        $this->assertSame('Satuan per gulung.', Satuan::where('nama_satuan', 'Roll')->value('keterangan'));
        $this->assertSame(79, Satuan::count());
        $this->assertSame(1, Satuan::where('nama_satuan', 'Set')->count());
        $this->assertSame(0, Satuan::where('nama_satuan', 'Bks')->count());
        $this->assertNotNull(Satuan::where('nama_satuan', 'Persen (%)')->first());
        $this->assertNotNull(Satuan::where('nama_satuan', 'Satuan Kredit Semester (SKS)')->first());
        $this->assertSame(0, Iku::whereNull('satuan_id')->count());
    }

    public function test_pangkat_golongan_reference_uses_simpra_pangkat_data(): void
    {
        $this->assertSame('Penata Muda', PangkatGolongan::where('kode', 'III/a')->value('nama_pangkat'));
        $this->assertSame('Pembina Utama Muda', PangkatGolongan::where('kode', 'IV/c')->value('nama_pangkat'));
        $this->assertSame(13, PangkatGolongan::count());
        $this->assertSame(0, PangkatGolongan::where('kode', 'I/a')->count());
    }

    public function test_rubrik_structure_endpoint_returns_seeded_iki_for_each_actor(): void
    {
        $tahun = TahunAnggaran::where('tahun', 2026)->firstOrFail();
        $admin = User::where('username', 'superadmin')->firstOrFail();

        foreach (AktorIki::cases() as $aktor) {
            $this->actingAs($admin)
                ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
                ->getJson(route('remunerasi.struktur', ['aktor' => $aktor->value]))
                ->assertOk()
                ->assertJsonCount(5, 'data.klaster');
        }
    }

    public function test_remunerasi_job_endpoint_applies_global_formula(): void
    {
        $tahun = TahunAnggaran::where('tahun', 2026)->firstOrFail();
        $admin = User::where('username', 'superadmin')->firstOrFail();
        AppSetting::where('setting_key', AppSetting::GLOBAL_KEY)->update(['pir' => '3200.0000']);

        $this->actingAs($admin)
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->getJson(route('remunerasi.data'))
            ->assertOk()
            ->assertJsonFragment([
                'nama_jabatan' => 'Rektor',
                'grade' => 'Grade 17',
                'nilai_jv' => '3000.0000',
                'pir' => '3200.0000',
                'jumlah_remun_100' => '9600000.0000',
                'p1_tetap_bulanan' => '2880000.0000',
                'p2_dasar' => '6720000.0000',
                'p2_plafon' => '13440000.0000',
            ]);
    }

    public function test_demo_data_is_seeded_for_active_year_only(): void
    {
        $this->assertSame(3, User::where('role', User::ROLE_PEGAWAI)->count());
        $this->assertSame(120, IkuUnitKerja::count(), '40 IKU x 3 unit pada tahun aktif');
        $this->assertSame(0, IkuUnitKerja::whereHas('iku.tahunAnggaran', fn ($q) => $q->where('tahun', '!=', 2026))->count());
    }

    public function test_seeding_twice_changes_nothing(): void
    {
        $before = $this->tableCounts();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, $this->tableCounts());
    }

    public function test_reseeding_does_not_reset_changed_superadmin_password(): void
    {
        $admin = User::where('username', 'superadmin')->firstOrFail();
        $admin->update(['password' => 'sandi-baru-yang-panjang']);

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Hash::check('sandi-baru-yang-panjang', $admin->fresh()->password));
    }

    public function test_primary_keys_are_uuid_v7(): void
    {
        foreach ([User::first(), UnitKerja::first(), Iku::first(), Iki::first(), IkuJabatan::first(), Jabatan::first(), GradeRemunerasi::first(), AppSetting::first(), PangkatGolongan::first()] as $model) {
            $this->assertTrue(Str::isUuid($model->getKey(), 7), $model::class.' id bukan UUIDv7');
        }
    }

    private function iku(string $kode, int $tahun): Iku
    {
        return Iku::where('kode_iku', $kode)
            ->whereHas('tahunAnggaran', fn ($q) => $q->where('tahun', $tahun))
            ->firstOrFail();
    }

    /** @return array<string, int> */
    private function tableCounts(): array
    {
        $tables = [
            'users', 'tahun_anggaran', 'unit_kerja', 'jabatan', 'pangkat_golongan', 'jenis_kepegawaian', 'kategori_pegawai', 'satuan', 'sumber_sistem', 'kelompok_indikator',
            'sasaran_indikator', 'iku', 'iku_unit_kerja', 'katalog_kegiatan', 'verifikator', 'iku_sumber_sistem',
            'dokumen_bukti', 'iku_jabatan', 'sifat_komponen', 'iki', 'sub_iki', 'iki_sistem_bukti', 'iki_iku',
            'kebijakan_remunerasi', 'jabatan_remunerasi', 'grade_remunerasi', 'rubrik_remunerasi',
        ];

        return collect($tables)->mapWithKeys(fn (string $t) => [$t => \DB::table($t)->count()])->all();
    }
}
