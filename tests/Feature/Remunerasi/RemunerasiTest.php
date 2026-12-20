<?php

namespace Tests\Feature\Remunerasi;

use App\Enums\AktorIki;
use App\Enums\KlasifikasiDosen;
use App\Enums\StatusBkd;
use App\Models\AppSetting;
use App\Models\BkdSemester;
use App\Models\GradeRemunerasi;
use App\Models\Iki;
use App\Models\JenisKepegawaian;
use App\Models\Jabatan;
use App\Models\KategoriPegawai;
use App\Models\ProfilePegawai;
use App\Models\SimulasiRemunerasi;
use App\Models\SubIki;
use App\Models\TahunAnggaran;
use App\Models\Unor;
use App\Models\User;
use App\Services\TahunAnggaranAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RemunerasiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    private function pegawai(): User
    {
        return User::factory()->create(['role' => User::ROLE_PEGAWAI]);
    }

    public function test_guest_and_pegawai_cannot_access_remunerasi(): void
    {
        $this->get(route('remunerasi.index'))->assertRedirect(route('login'));
        $this->get(route('remunerasi.pengaturan.index'))->assertRedirect(route('login'));
        $this->get(route('remunerasi.bkd.index'))->assertRedirect(route('login'));
        $this->getJson(route('remunerasi.data'))->assertUnauthorized();
        $this->getJson(route('remunerasi.struktur'))->assertUnauthorized();
        $this->getJson(route('remunerasi.bkd.data'))->assertUnauthorized();

        $pegawai = $this->pegawai();
        $this->actingAs($pegawai)->get(route('remunerasi.index'))->assertForbidden();
        $this->actingAs($pegawai)->get(route('remunerasi.pengaturan.index'))->assertForbidden();
        $this->actingAs($pegawai)->get(route('remunerasi.bkd.index'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('remunerasi.data'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('remunerasi.bkd.data'))->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('remunerasi.simulasi'), [])->assertForbidden();
    }

    public function test_admin_can_view_rubrik_from_iki_and_job_tariffs(): void
    {
        $this->aturPIR();
        [$tahun, $jabatan] = $this->buatJabatan();
        Iki::factory()->create([
            'aktor' => AktorIki::Dosen,
            'kode' => 'IKI-1',
            'klaster' => 'Capaian SKP',
            'kriteria' => 'Target SKP tahunan',
            'bobot' => '200.00',
        ]);

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->get(route('remunerasi.rubrik.index'))
            ->assertOk()
            ->assertViewIs('remunerasi.rubrik')
            ->assertSee('Rubrik Remunerasi')
            ->assertSee('Skala Predikat dan P2')
            ->assertSee('Grade dan Tarif');

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->get(route('remunerasi.simulator.index'))
            ->assertOk()
            ->assertSee('data-pilih-jabatan-hint', false)
            ->assertSee('Pilih jabatan terlebih dahulu untuk mengaktifkan pengaturan capaian IKI.');

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->getJson(route('remunerasi.struktur', ['aktor' => AktorIki::Dosen->value]))
            ->assertOk()
            ->assertJsonPath('data.klaster.0.bobot', 200)
            ->assertJsonPath('data.klaster.0.kriteria', 'Target SKP tahunan');

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->getJson(route('remunerasi.data'))
            ->assertOk()
            ->assertJsonPath('meta.konfigurasi_lengkap', true)
            ->assertJsonFragment([
                'id' => $jabatan->id,
                'nama_jabatan' => 'Rektor',
                'grade' => 'Grade 17',
                'nilai_jv' => '10.0000',
                'pir' => '3200.0000',
                'jumlah_remun_100' => '32000.0000',
                'p1_tetap_bulanan' => '9600.0000',
                'p2_dasar' => '22400.0000',
                'p2_plafon' => '44800.0000',
            ]);
    }

    public function test_rubrik_structure_includes_descriptions_for_parent_and_sub_iki_tiers(): void
    {
            $dosen = Iki::factory()->create([
                'aktor' => AktorIki::Dosen,
                'kode' => 'IKI-3',
                'klaster' => 'Produktivitas Akademik',
                'bobot' => '20.00',
            ]);
            SubIki::factory()->create([
                'iki_id' => $dosen->id,
                'aktor' => AktorIki::Dosen,
                'kode' => 'IKI-3A',
                'klaster' => 'Publikasi Bereputasi',
                'bobot' => '20.00',
                'label_pengukuran_1' => 'T-0',
                'deskripsi_pengukuran_1' => 'Publikasi pada tahun berjalan.',
                'nilai_pengukuran_1_min' => '0',
                'nilai_pengukuran_1_max' => '0',
                'skor_pengukuran_1' => '20.00',
            ]);
            Iki::factory()->create([
                'aktor' => AktorIki::Tendik,
                'kode' => 'IKI-2',
                'klaster' => 'Kedisiplinan',
                'bobot' => '40.00',
                'label_pengukuran_1' => 'Kepuasan minimal 80%',
                'deskripsi_pengukuran_1' => 'Layanan memenuhi ambang kepuasan.',
                'nilai_pengukuran_1_min' => '80',
                'nilai_pengukuran_1_max' => '100',
                'skor_pengukuran_1' => '40.00',
            ]);

            $this->actingAs($this->admin())
                ->getJson(route('remunerasi.struktur', ['aktor' => AktorIki::Dosen->value]))
                ->assertOk()
                ->assertJsonPath('data.klaster.0.sub_iki.0.tiers.0.deskripsi', 'Publikasi pada tahun berjalan.');

            $this->actingAs($this->admin())
                ->getJson(route('remunerasi.struktur', ['aktor' => AktorIki::Tendik->value]))
                ->assertOk()
                ->assertJsonPath('data.klaster.0.tiers.0.deskripsi', 'Layanan memenuhi ambang kepuasan.');
    }

    public function test_simulation_uses_saved_bkd_status_and_linear_p2_formula(): void
    {
        [$tahun, $jabatan] = $this->buatJabatan();
        $pegawai = $this->buatProfilDosen($jabatan);
        $iki = Iki::factory()->create([
            'aktor' => AktorIki::Dosen,
            'kode' => 'IKI-1',
            'klaster' => 'Capaian SKP',
            'bobot' => '200.00',
        ]);
        $payload = [
            'aktor' => AktorIki::Dosen->value,
            'profile_pegawai_id' => $pegawai->id,
            'semester' => 1,
            'klaster' => [$iki->id => 50],
        ];

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.bkd.store'), [
                'profile_pegawai_id' => $pegawai->id,
                'semester' => 1,
                'klasifikasi_dosen' => KlasifikasiDosen::DosenMurni->value,
                'sks_pendidikan' => 6,
                'sks_penelitian' => 4,
                'sks_pkm' => 2,
                'sks_penunjang' => 2,
            ])
            ->assertCreated();

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->getJson(route('remunerasi.bkd.data'))
            ->assertOk()
            ->assertJsonPath('data.0.total_sks', '14.00')
            ->assertJsonPath('data.0.status', 'memenuhi');

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), $payload)
            ->assertOk()
            ->assertJsonPath('data.total_skor', 100)
            ->assertJsonPath('data.status_bkd', 'memenuhi')
            ->assertJsonPath('data.persentase_p2', 50)
            ->assertJsonPath('data.p1_tetap_bulanan', '9600.0000')
            ->assertJsonPath('data.p2_dasar', '22400.0000')
            ->assertJsonPath('data.p2_plafon', '44800.0000')
            ->assertJsonPath('data.p2_dibayar', '22400.0000')
            ->assertJsonPath('data.total_estimasi', '32000.0000')
            ->assertJsonPath('data.total_dibayar', '32000.0000');

        $payload['semester'] = 2;
        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), $payload)
            ->assertOk()
            ->assertJsonPath('data.p2_dibayar', null)
            ->assertJsonPath('data.total_estimasi', '32000.0000')
            ->assertJsonPath('data.total_dibayar', null);

        $payload['semester'] = 1;
        $record = BkdSemester::query()->firstOrFail();
        $payloadBkd = [
            'profile_pegawai_id' => $pegawai->id,
            'semester' => 1,
            'klasifikasi_dosen' => KlasifikasiDosen::DosenMurni->value,
            'sks_pendidikan' => 2,
            'sks_penelitian' => 1,
            'sks_pkm' => 0,
            'sks_penunjang' => 0,
            'updated_at' => $record->updated_at->toJSON(),
        ];
        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->putJson(route('remunerasi.bkd.update', $record), $payloadBkd)
            ->assertOk();

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), $payload)
            ->assertOk()
            ->assertJsonPath('data.p2_dibayar', '0.0000')
            ->assertJsonPath('data.total_estimasi', '9600.0000')
            ->assertJsonPath('data.bkd_menahan_p2', true);

        $payload['klaster'][$iki->id] = 100;
        $payloadBkd['sks_pendidikan'] = 6;
        $payloadBkd['sks_penelitian'] = 4;
        $payloadBkd['sks_pkm'] = 2;
        $payloadBkd['sks_penunjang'] = 2;
        $payloadBkd['updated_at'] = $record->fresh()->updated_at->toJSON();
        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->putJson(route('remunerasi.bkd.update', $record), $payloadBkd)
            ->assertOk();
        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), $payload)
            ->assertOk()
            ->assertJsonPath('data.total_skor', 200)
            ->assertJsonPath('data.faktor_pengali', 2)
            ->assertJsonPath('data.p2_dibayar', '44800.0000')
            ->assertJsonPath('data.total_estimasi', '54400.0000');
    }

    public function test_simulation_requires_global_settings_and_a_configured_job(): void
    {
        [$tahun, $jabatan] = $this->buatJabatan();
        $pegawai = $this->buatProfilDosen($jabatan);
        AppSetting::query()->where('setting_key', AppSetting::GLOBAL_KEY)->update(['pir' => null]);
        $payload = [
            'aktor' => AktorIki::Dosen->value,
            'profile_pegawai_id' => $pegawai->id,
            'semester' => 1,
        ];

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.pengaturan.0', 'Lengkapi PIR dan plafon P2 pada Pengaturan Remunerasi sebelum menghitung.');

        $this->aturPIR();
        $jabatan->update(['grade_remunerasi_id' => null]);
        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.profile_pegawai_id.0', 'Dosen yang dipilih belum memiliki jabatan untuk simulasi remunerasi.');
    }

    public function test_simulation_caps_score_at_the_global_p2_ceiling(): void
    {
        [$tahun, $jabatan] = $this->buatJabatan();
        $pegawai = $this->buatProfilDosen($jabatan);
        $this->buatBkdMemenuhi($tahun, $pegawai);
        AppSetting::query()->where('setting_key', AppSetting::GLOBAL_KEY)->update([
            'pir' => '3200.0000',
            'p2_plafon_persen' => '100.00',
        ]);
        $iki = Iki::factory()->create([
            'aktor' => AktorIki::Dosen,
            'kode' => 'IKI-1',
            'klaster' => 'Capaian SKP',
            'bobot' => '200.00',
        ]);

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), [
                'aktor' => AktorIki::Dosen->value,
                'profile_pegawai_id' => $pegawai->id,
                'semester' => 1,
                'klaster' => [$iki->id => 100],
            ])
            ->assertOk()
            ->assertJsonPath('data.total_skor', 100)
            ->assertJsonPath('data.plafon_skor', 100)
            ->assertJsonPath('data.p2_dibayar', '22400.0000');
    }

    public function test_tendik_simulation_does_not_apply_bkd_gate(): void
    {
        [, $jabatan] = $this->buatJabatan();
        $iki = Iki::factory()->create([
            'aktor' => AktorIki::Tendik,
            'kode' => 'IKI-1',
            'klaster' => 'Capaian SKP',
            'bobot' => '200.00',
        ]);

        $this->actingAs($this->admin())
            ->postJson(route('remunerasi.simulasi'), [
                'aktor' => AktorIki::Tendik->value,
                'jabatan_id' => $jabatan->id,
                'klaster' => [$iki->id => 50],
            ])
            ->assertOk()
            ->assertJsonPath('data.status_bkd', StatusBkd::TidakBerlaku->value)
            ->assertJsonPath('data.p2_dibayar', '22400.0000');
    }

    public function test_dtt_bkd_uses_education_minimum_without_dm_combined_threshold(): void
    {
        [$tahun, $jabatan] = $this->buatJabatan();
        $pegawai = $this->buatProfilDosen($jabatan);

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.bkd.store'), [
                'profile_pegawai_id' => $pegawai->id,
                'semester' => 1,
                'klasifikasi_dosen' => 'dosen_tugas_tambahan',
                'sks_pendidikan' => 3,
                'sks_penelitian' => 2,
                'sks_pkm' => 1,
                'sks_penunjang' => 6,
            ])
            ->assertCreated();

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->getJson(route('remunerasi.bkd.data'))
            ->assertOk()
            ->assertJsonPath('data.0.total_sks', '12.00')
            ->assertJsonPath('data.0.status', 'memenuhi');
    }

    public function test_invalid_simulation_input_returns_field_errors(): void
    {
        $this->actingAs($this->admin())
            ->postJson(route('remunerasi.simulasi'), [
                'aktor' => 'pegawai',
                'jabatan_id' => 'not-a-uuid',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['aktor', 'jabatan_id']]);
    }

    public function test_admin_can_update_global_settings_with_audit(): void
    {
        $admin = $this->admin();
        $setting = AppSetting::query()->where('setting_key', AppSetting::GLOBAL_KEY)->firstOrFail();

        $this->actingAs($admin)
            ->get(route('remunerasi.pengaturan.index'))
            ->assertOk()
            ->assertViewIs('remunerasi.pengaturan')
            ->assertSee('data-updated-at="'.$setting->updated_at->toJSON().'"', false);

        $this->actingAs($admin)
            ->putJson(route('remunerasi.pengaturan.update', $setting), $this->pengaturanPayload($setting, [
                'pir' => '3450.0000',
                'p2_plafon_persen' => '200',
                'bkd_dm_min_dik_lit_sks' => '10',
            ]))
            ->assertOk()
            ->assertJsonPath('data.pir', '3450.0000')
            ->assertJsonPath('data.bkd_dm_min_dik_lit_sks', '10.00');

        $this->assertSame('3450.0000', $setting->fresh()->pir);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $setting->id, 'aksi' => 'UPDATE']);

        $this->actingAs($admin)
            ->putJson(route('remunerasi.pengaturan.update', $setting), $this->pengaturanPayload($setting->fresh(), [
                'pir' => '3450.0000',
                'p2_plafon_persen' => '200.01',
            ]))
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['p2_plafon_persen']]);
    }

    public function test_comparison_keeps_snapshot_and_is_private_to_its_owner(): void
    {
        [$tahun, $jabatan] = $this->buatJabatan();
        $iki = Iki::factory()->create([
            'aktor' => AktorIki::Dosen,
            'kode' => 'IKI-1',
            'klaster' => 'Capaian SKP',
            'bobot' => '200.00',
        ]);
        $admin = $this->admin();
        $pegawai = $this->buatProfilDosen($jabatan);
        $this->buatBkdMemenuhi($tahun, $pegawai);
        $payload = [
            'nama_skenario' => 'Target setengah',
            'aktor' => AktorIki::Dosen->value,
            'profile_pegawai_id' => $pegawai->id,
            'semester' => 1,
            'klaster' => [$iki->id => 50],
        ];

        $saved = $this->actingAs($admin)
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.perbandingan.store'), $payload)
            ->assertCreated()
            ->assertJsonPath('data.nama_jabatan', 'Rektor')
            ->assertJsonPath('data.total_skor', 100);

        $id = $saved->json('data.id');
        $this->assertDatabaseHas('simulasi_remunerasi', [
            'id' => $id,
            'user_id' => $admin->id,
            'jabatan_id' => $jabatan->id,
            'rubrik_remunerasi_id' => null,
            'nama_skenario' => 'Target setengah',
        ]);
        $this->assertSame('3200.0000', SimulasiRemunerasi::findOrFail($id)->hasil['pir']);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $id, 'aksi' => 'CREATE']);

        $this->actingAs($this->admin())
            ->getJson(route('remunerasi.perbandingan.index'))
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->actingAs($admin)
            ->deleteJson(route('remunerasi.perbandingan.destroy', ['id' => $id]))
            ->assertOk();
        $this->assertSoftDeleted('simulasi_remunerasi', ['id' => $id]);
    }

    public function test_job_list_query_count_stays_bounded(): void
    {
        $this->aturPIR();
        $grade = GradeRemunerasi::factory()->create();
        Jabatan::factory()->count(30)->create([
            'grade_remunerasi_id' => $grade->id,
            'jv' => '10.0000',
        ]);
        $admin = $this->admin();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('remunerasi.data'))->assertOk();
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(5, $jumlahQuery);
    }

    public function test_simulation_schema_keeps_legacy_comparison_reference_and_adds_master_job(): void
    {
        $this->assertTrue(Schema::hasColumn('simulasi_remunerasi', 'rubrik_remunerasi_id'));
        $this->assertTrue(Schema::hasColumn('simulasi_remunerasi', 'jabatan_id'));
        $this->assertTrue(Schema::hasColumn('jabatan', 'grade_remunerasi_id'));
        $this->assertTrue(Schema::hasColumn('jabatan', 'jv'));
    }

    private function aturPIR(): AppSetting
    {
        $setting = AppSetting::query()->where('setting_key', AppSetting::GLOBAL_KEY)->firstOrFail();
        $setting->update(['pir' => '3200.0000', 'p2_plafon_persen' => '200.00']);

        return $setting;
    }

    private function buatProfilDosen(Jabatan $jabatan, string $suffix = '1'): ProfilePegawai
    {
        $unor = Unor::query()->create([
            'kode' => 'TEST-'.$suffix,
            'nama' => 'Unit Uji',
            'jenis_unor' => 'Unit Kerja',
            'level' => 1,
        ]);
        $jenis = JenisKepegawaian::query()->create(['nama' => 'PNS']);
        $kategori = KategoriPegawai::query()->create(['nama' => 'Dosen']);

        return ProfilePegawai::query()->create([
            'unor_id' => $unor->id,
            'jabatan_id' => $jabatan->id,
            'jenis_kepegawaian_id' => $jenis->id,
            'kategori_pegawai_id' => $kategori->id,
            'nip' => 'TEST-NIP-'.$suffix,
            'nama' => 'Dosen Uji '.$suffix,
        ]);
    }

    private function buatBkdMemenuhi(TahunAnggaran $tahun, ProfilePegawai $pegawai): BkdSemester
    {
        return BkdSemester::query()->create([
            'profile_pegawai_id' => $pegawai->id,
            'tahun_anggaran_id' => $tahun->id,
            'semester' => 1,
            'klasifikasi_dosen' => KlasifikasiDosen::DosenMurni,
            'sks_pendidikan' => '6.00',
            'sks_penelitian' => '4.00',
            'sks_pkm' => '2.00',
            'sks_penunjang' => '2.00',
            'total_sks' => '14.00',
            'status' => StatusBkd::Memenuhi,
            'ketentuan_snapshot' => [
                'bkd_min_total_sks' => '12.00',
                'bkd_max_total_sks' => '16.00',
                'bkd_min_pendidikan_sks' => '3.00',
                'bkd_min_penelitian_sks' => '2.00',
                'bkd_min_pkm_sks' => '1.00',
                'bkd_min_penunjang_sks' => '1.00',
                'bkd_dm_min_dik_lit_sks' => '9.00',
            ],
        ]);
    }

    /** @param array<string, string> $overrides
     *  @return array<string, string>
     */
    private function pengaturanPayload(AppSetting $setting, array $overrides = []): array
    {
        return array_merge([
            'pir' => $setting->pir ?? '3200.0000',
            'p2_plafon_persen' => $setting->p2_plafon_persen,
            'bkd_min_total_sks' => $setting->bkd_min_total_sks,
            'bkd_max_total_sks' => $setting->bkd_max_total_sks,
            'bkd_min_pendidikan_sks' => $setting->bkd_min_pendidikan_sks,
            'bkd_min_penelitian_sks' => $setting->bkd_min_penelitian_sks,
            'bkd_min_pkm_sks' => $setting->bkd_min_pkm_sks,
            'bkd_min_penunjang_sks' => $setting->bkd_min_penunjang_sks,
            'bkd_dm_min_dik_lit_sks' => $setting->bkd_dm_min_dik_lit_sks,
            'updated_at' => $setting->updated_at->toJSON(),
        ], $overrides);
    }

    /** @return array{TahunAnggaran, Jabatan} */
    private function buatJabatan(): array
    {
        $tahun = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        $grade = GradeRemunerasi::factory()->create(['nama' => 'Grade 17']);
        $jabatan = Jabatan::factory()->create([
            'nama_jabatan' => 'Rektor',
            'grade_remunerasi_id' => $grade->id,
            'jv' => '10.0000',
        ]);
        $this->aturPIR();

        return [$tahun, $jabatan];
    }
}
