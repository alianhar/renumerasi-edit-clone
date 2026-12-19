<?php

namespace Tests\Feature\Remunerasi;

use App\Enums\AktorIki;
use App\Enums\StatusBkd;
use App\Models\Iki;
use App\Models\JabatanRemunerasi;
use App\Models\KebijakanRemunerasi;
use App\Models\RubrikRemunerasi;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\TahunAnggaranAktif;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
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
        $this->get(route('remunerasi.rubrik.index'))->assertRedirect(route('login'));
        $this->get(route('remunerasi.simulator.index'))->assertRedirect(route('login'));
        $this->getJson(route('remunerasi.data'))->assertUnauthorized();
        $this->getJson(route('remunerasi.struktur'))->assertUnauthorized();
        $this->getJson(route('remunerasi.perbandingan.index'))->assertUnauthorized();

        $pegawai = $this->pegawai();
        $this->actingAs($pegawai)->get(route('remunerasi.index'))->assertForbidden();
        $this->actingAs($pegawai)->get(route('remunerasi.rubrik.index'))->assertForbidden();
        $this->actingAs($pegawai)->get(route('remunerasi.simulator.index'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('remunerasi.data'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('remunerasi.struktur'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('remunerasi.perbandingan.index'))->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('remunerasi.simulasi'), [])->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('remunerasi.perbandingan.store'), [])->assertForbidden();
    }

    public function test_admin_can_view_the_rubrik_and_empty_tendik_state(): void
    {
        [$tahun, $kebijakan] = $this->buatKebijakan();
        $rubrik = $this->buatRubrik($kebijakan);

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->get(route('remunerasi.index'))
            ->assertOk()
            ->assertViewIs('remunerasi.simulator')
            ->assertSee('Daftar perbandingan saya');

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->get(route('remunerasi.rubrik.index'))
            ->assertOk()
            ->assertViewIs('remunerasi.rubrik')
            ->assertSee('Rubrik Remunerasi Dosen');

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->getJson(route('remunerasi.data', ['aktor' => AktorIki::Dosen->value]))
            ->assertOk()
            ->assertJsonPath('meta.tahun', 2026)
            ->assertJsonPath('meta.indeks_penyesuaian', '1.00')
            ->assertJsonFragment([
                'id' => $rubrik->id,
                'nama_jabatan' => 'Asisten Ahli',
                'jumlah_remun_100' => '9600000.0000',
                'p1_tetap_bulanan' => '2880000.0000',
                'p2_plafon_150' => '14400000.0000',
            ]);

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->getJson(route('remunerasi.data', ['aktor' => AktorIki::Tendik->value]))
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->actingAs($this->admin())
            ->getJson(route('remunerasi.struktur', ['aktor' => AktorIki::Dosen->value]))
            ->assertOk()
            ->assertJsonPath('data.aktor', AktorIki::Dosen->value);
    }

    public function test_rubrik_uses_a_separate_jabatan_master(): void
    {
        $this->assertTrue(Schema::hasTable('jabatan_remunerasi'));
        $this->assertTrue(Schema::hasTable('grade_remunerasi'));
        $this->assertTrue(Schema::hasColumn('rubrik_remunerasi', 'jabatan_remunerasi_id'));
        $this->assertTrue(Schema::hasColumn('rubrik_remunerasi', 'grade_remunerasi_id'));
        $this->assertFalse(Schema::hasColumn('rubrik_remunerasi', 'grade'));
        $this->assertFalse(Schema::hasColumn('rubrik_remunerasi', 'aktor'));
        $this->assertFalse(Schema::hasColumn('rubrik_remunerasi', 'nama_jabatan'));
    }

    public function test_simulation_rejects_invalid_input_with_field_errors(): void
    {
        $this->actingAs($this->admin())
            ->postJson(route('remunerasi.simulasi'), [
                'aktor' => 'pegawai',
                'tarif_id' => 'not-a-uuid',
                'status_bkd' => 'unknown',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['aktor', 'tarif_id', 'status_bkd']]);
    }

    public function test_rubrik_endpoint_keeps_queries_bounded_as_rows_increase(): void
    {
        [$tahun, $kebijakan] = $this->buatKebijakan();
        RubrikRemunerasi::factory()->count(30)->create([
            'kebijakan_remunerasi_id' => $kebijakan->id,
        ]);
        $admin = $this->admin();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->getJson(route('remunerasi.data'))
            ->assertOk();
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(5, $jumlahQuery);
    }

    public function test_tariffs_without_jv_are_not_offered_for_simulation(): void
    {
        [$tahun, $kebijakan] = $this->buatKebijakan();
        $this->buatRubrik($kebijakan, ['nilai_jv' => null]);

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->getJson(route('remunerasi.data', ['aktor' => AktorIki::Dosen->value]))
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_tariffs_are_not_offered_when_annual_pir_is_missing(): void
    {
        [$tahun, $kebijakan] = $this->buatKebijakan();
        $this->buatRubrik($kebijakan);
        $kebijakan->update(['pir' => null]);

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->getJson(route('remunerasi.data', ['aktor' => AktorIki::Dosen->value]))
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_pir_is_configured_once_per_annual_policy(): void
    {
        $this->assertTrue(Schema::hasColumn('kebijakan_remunerasi', 'pir'));
        $this->assertFalse(Schema::hasColumn('rubrik_remunerasi', 'pir'));
    }

    public function test_remunerasi_uses_iki_score_bands_and_bkd_status(): void
    {
        [$tahun, $kebijakan] = $this->buatKebijakan();
        $rubrik = $this->buatRubrik($kebijakan);
        $items = $this->buatSkemaLengkap();
        $admin = $this->admin();

        $cases = [
            [86.25, [], 69, 0, '2880000.0000'],
            [87.5, [], 70, 0.75, '10080000.0000'],
            [100, ['IKI-2' => true], 90, 1, '12480000.0000'],
            [100, ['IKI-2' => true, 'IKI-3' => true], 110, 1.25, '14880000.0000'],
            [100, ['IKI-2' => true, 'IKI-3' => true, 'IKI-4' => true], 130, 1.5, '17280000.0000'],
            [100, ['IKI-2' => true, 'IKI-3' => true, 'IKI-4' => true, 'IKI-5' => true], 150, 1.5, '17280000.0000'],
        ];

        foreach ($cases as [$skp, $tambahan, $skor, $pengali, $total]) {
            $input = ['klaster' => [$items['IKI-1']->id => $skp], 'sub' => []];
            foreach ($tambahan as $kode => $aktif) {
                $input['klaster'][$items[$kode]->id] = $aktif;
            }

            $this->actingAs($admin)
                ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
                ->postJson(route('remunerasi.simulasi'), [
                    'aktor' => AktorIki::Dosen->value,
                    'tarif_id' => $rubrik->id,
                    'status_bkd' => StatusBkd::Memenuhi->value,
                    ...$input,
                ])
                ->assertOk()
                ->assertJsonPath('data.total_skor', $skor)
                ->assertJsonPath('data.faktor_pengali', $pengali)
                ->assertJsonPath('data.total_estimasi', $total);
        }

        $tm = $this->actingAs($admin)
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), [
                'aktor' => AktorIki::Dosen->value,
                'tarif_id' => $rubrik->id,
                'status_bkd' => StatusBkd::TidakMemenuhi->value,
                'klaster' => [$items['IKI-1']->id => 100],
            ]);
        $tm->assertOk()
            ->assertJsonPath('data.p2_dibayar', '0.0000')
            ->assertJsonPath('data.total_estimasi', '2880000.0000')
            ->assertJsonPath('data.bkd_menahan_p2', true);

        $belumDiketahui = $this->actingAs($admin)
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), [
                'aktor' => AktorIki::Dosen->value,
                'tarif_id' => $rubrik->id,
                'status_bkd' => StatusBkd::BelumDiketahui->value,
                'klaster' => [$items['IKI-1']->id => 100],
            ]);
        $belumDiketahui->assertOk()
            ->assertJsonPath('data.p2_dibayar', null)
            ->assertJsonPath('data.total_estimasi', null)
            ->assertJsonPath('data.bkd_menahan_p2', true);
    }

    public function test_two_hundred_percent_requires_explicit_tariff_conditions_high_score_and_bkd_m(): void
    {
        [$tahun, $kebijakan] = $this->buatKebijakan();
        $rubrik = $this->buatRubrik($kebijakan, [
            'p2_maks_pengali' => '2.00',
            'p2_200_min_skor' => '150.00',
            'p2_200_syarat' => 'Syarat khusus yang harus diverifikasi.',
        ]);
        $items = $this->buatSkemaLengkap();
        $klaster = [];
        foreach ($items as $item) {
            $klaster[$item->id] = $item->kode === 'IKI-1' ? 100 : true;
        }

        $payload = [
            'aktor' => AktorIki::Dosen->value,
            'tarif_id' => $rubrik->id,
            'status_bkd' => StatusBkd::Memenuhi->value,
            'klaster' => $klaster,
            'syarat_200_terpenuhi' => false,
        ];

        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), $payload)
            ->assertOk()
            ->assertJsonPath('data.total_skor', 150)
            ->assertJsonPath('data.faktor_pengali', 1.5);

        $payload['syarat_200_terpenuhi'] = true;
        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), $payload)
            ->assertOk()
            ->assertJsonPath('data.faktor_pengali', 2)
            ->assertJsonPath('data.p2_dibayar', '19200000.0000');

        $payload['status_bkd'] = StatusBkd::TidakMemenuhi->value;
        $this->actingAs($this->admin())
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.simulasi'), $payload)
            ->assertOk()
            ->assertJsonPath('data.faktor_pengali', 0)
            ->assertJsonPath('data.p2_dibayar', '0.0000');
    }

    public function test_admin_can_save_compare_and_delete_only_their_own_simulations(): void
    {
        [$tahun, $kebijakan] = $this->buatKebijakan();
        $rubrik = $this->buatRubrik($kebijakan);
        $items = $this->buatSkemaLengkap();
        $admin = $this->admin();
        $isian = ['klaster' => [$items['IKI-1']->id => 100], 'sub' => []];
        $payload = [
            'nama_skenario' => 'Target dasar',
            'aktor' => AktorIki::Dosen->value,
            'tarif_id' => $rubrik->id,
            'status_bkd' => StatusBkd::Memenuhi->value,
            ...$isian,
        ];

        $saved = $this->actingAs($admin)
            ->withSession([TahunAnggaranAktif::SESSION_KEY => $tahun->id])
            ->postJson(route('remunerasi.perbandingan.store'), $payload)
            ->assertCreated()
            ->assertJsonPath('data.nama_skenario', 'Target dasar')
            ->assertJsonPath('data.nama_jabatan', 'Asisten Ahli')
            ->assertJsonPath('data.total_skor', 80);

        $id = $saved->json('data.id');
        $this->assertDatabaseHas('simulasi_remunerasi', [
            'id' => $id,
            'user_id' => $admin->id,
            'nama_skenario' => 'Target dasar',
        ]);
        $this->assertDatabaseHas('audit_log', [
            'entitas_tabel' => 'simulasi_remunerasi',
            'entitas_id' => $id,
            'aksi' => 'CREATE',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)
            ->getJson(route('remunerasi.perbandingan.index'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $id)
            ->assertJsonPath('data.0.total_skor', 80);
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(5, $jumlahQuery);

        $this->actingAs($this->admin())
            ->getJson(route('remunerasi.perbandingan.index'))
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->actingAs($this->admin())
            ->deleteJson(route('remunerasi.perbandingan.destroy', ['id' => $id]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->deleteJson(route('remunerasi.perbandingan.destroy', ['id' => $id]))
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertSoftDeleted('simulasi_remunerasi', ['id' => $id]);
        $this->assertDatabaseHas('audit_log', [
            'entitas_tabel' => 'simulasi_remunerasi',
            'entitas_id' => $id,
            'aksi' => 'DELETE',
        ]);
    }

    public function test_duplicate_tariff_is_rejected_by_the_unique_constraint_and_keys_are_uuid_v7(): void
    {
        [, $kebijakan] = $this->buatKebijakan();
        $jabatan = JabatanRemunerasi::factory()->create([
            'aktor' => AktorIki::Dosen,
            'nama_jabatan' => 'Asisten Ahli',
        ]);
        $rubrik = $this->buatRubrik($kebijakan, ['jabatan_remunerasi_id' => $jabatan->id]);

        $this->assertTrue(Str::isUuid($rubrik->id, 7));

        $this->expectException(QueryException::class);
        $this->buatRubrik($kebijakan, [
            'jabatan_remunerasi_id' => $jabatan->id,
            'grade_remunerasi_id' => $rubrik->grade_remunerasi_id,
        ]);
    }

    /**
     * @return array{TahunAnggaran, KebijakanRemunerasi}
     */
    private function buatKebijakan(): array
    {
        $tahun = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        $kebijakan = KebijakanRemunerasi::factory()->create([
            'tahun_anggaran_id' => $tahun->id,
            'indeks_penyesuaian_p2' => '1.00',
        ]);

        return [$tahun, $kebijakan];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function buatRubrik(KebijakanRemunerasi $kebijakan, array $overrides = []): RubrikRemunerasi
    {
        $jabatanId = $overrides['jabatan_remunerasi_id'] ?? JabatanRemunerasi::factory()->create([
            'aktor' => AktorIki::Dosen,
            'nama_jabatan' => 'Asisten Ahli',
        ])->id;

        return RubrikRemunerasi::factory()->create([
            'kebijakan_remunerasi_id' => $kebijakan->id,
            'jabatan_remunerasi_id' => $jabatanId,
            ...$overrides,
        ]);
    }

    /**
     * @return array<string, Iki>
     */
    private function buatSkemaLengkap(): array
    {
        $items = [];
        foreach ([
            'IKI-1' => 80,
            'IKI-2' => 10,
            'IKI-3' => 20,
            'IKI-4' => 20,
            'IKI-5' => 20,
        ] as $kode => $bobot) {
            $items[$kode] = Iki::factory()->create([
                'aktor' => AktorIki::Dosen,
                'kode' => $kode,
                'bobot' => $bobot,
            ]);
        }

        return $items;
    }
}
