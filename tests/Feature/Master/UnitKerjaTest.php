<?php

namespace Tests\Feature\Master;

use App\Models\AuditLog;
use App\Models\IkuUnitKerja;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UnitKerjaTest extends TestCase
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

    public function test_schema_matches_mstunitkerja_with_laravel_conventions(): void
    {
        $this->assertTrue(Schema::hasColumns('unit_kerja', [
            'id', 'sub_komponen', 'nama_unit', 'nip', 'namapejabat', 'alamat', 'jabatan',
            'created_at', 'updated_at', 'deleted_at',
        ]));
        $this->assertFalse(Schema::hasColumn('unit_kerja', 'kode_unit'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('master.unit-kerja.index'))->assertRedirect(route('login'));
        $this->getJson(route('master.unit-kerja.data'))->assertUnauthorized();
    }

    public function test_pegawai_is_forbidden_on_every_route(): void
    {
        $unit = UnitKerja::factory()->create();
        $user = $this->pegawai();

        $this->actingAs($user)->get(route('master.unit-kerja.index'))->assertForbidden();
        $this->actingAs($user)->getJson(route('master.unit-kerja.data'))->assertForbidden()
            ->assertJson(['success' => false, 'message' => 'Anda tidak memiliki akses untuk tindakan ini.']);
        $this->actingAs($user)->postJson(route('master.unit-kerja.store'), [
            'sub_komponen' => '1100', 'nama_unit' => 'Unit X',
        ])->assertForbidden();
        $this->actingAs($user)->putJson(route('master.unit-kerja.update', $unit), [
            'sub_komponen' => '1101', 'nama_unit' => 'Unit Y', 'updated_at' => $unit->updated_at->toJSON(),
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson(route('master.unit-kerja.destroy', $unit))->assertForbidden();

        $this->assertDatabaseHas('unit_kerja', ['id' => $unit->id, 'deleted_at' => null]);
    }

    public function test_admin_sees_the_page(): void
    {
        $this->actingAs($this->admin())->get(route('master.unit-kerja.index'))
            ->assertOk()
            ->assertViewIs('master.unit-kerja.index')
            ->assertSee('Tambah Unit Kerja');
    }

    public function test_data_endpoint_follows_the_json_contract(): void
    {
        UnitKerja::factory()->create([
            'sub_komponen' => '1100',
            'nama_unit' => 'Biro AUPK',
            'nip' => '197208151999031002',
            'namapejabat' => 'Dr. Pejabat A',
            'alamat' => 'Jl. Willem Iskandar',
            'jabatan' => 'Kepala Biro',
        ]);

        $this->actingAs($this->admin())->getJson(route('master.unit-kerja.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.terpotong', false)
            ->assertJsonFragment([
                'sub_komponen' => '1100',
                'nama_unit' => 'Biro AUPK',
                'nip' => '197208151999031002',
                'namapejabat' => 'Dr. Pejabat A',
                'alamat' => 'Jl. Willem Iskandar',
                'jabatan' => 'Kepala Biro',
            ])
            ->assertJsonStructure(['success', 'message', 'data' => [[
                'id', 'sub_komponen', 'nama_unit', 'nip', 'namapejabat', 'alamat', 'jabatan', 'updated_at',
            ]], 'errors']);
    }

    public function test_data_endpoint_query_count_does_not_grow_with_rows(): void
    {
        UnitKerja::factory()->count(30)->create();
        $admin = $this->admin();

        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('master.unit-kerja.data'))->assertOk();

        // 1 query daftar; sisanya auth. Tidak bertambah per baris.
        $this->assertLessThanOrEqual(3, count(DB::getQueryLog()));
    }

    public function test_admin_can_create_and_it_is_audited(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.unit-kerja.store'), [
            'sub_komponen' => ' 1100 ',
            'nama_unit' => '  Biro Administrasi Umum  ',
            'nip' => ' 197208151999031002 ',
            'namapejabat' => ' Dr. Pejabat A ',
            'alamat' => ' Jl. Willem Iskandar ',
            'jabatan' => ' Kepala Biro ',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Unit kerja "Biro Administrasi Umum" berhasil ditambahkan.');

        $unit = UnitKerja::where('sub_komponen', '1100')->firstOrFail();
        $log = AuditLog::where('entitas_id', $unit->id)->where('aksi', 'CREATE')->firstOrFail();

        $this->assertSame('1100', $unit->sub_komponen);
        $this->assertSame('Biro Administrasi Umum', $unit->nama_unit);
        $this->assertSame('197208151999031002', $unit->nip);
        $this->assertSame('Dr. Pejabat A', $unit->namapejabat);
        $this->assertSame('Jl. Willem Iskandar', $unit->alamat);
        $this->assertSame('Kepala Biro', $unit->jabatan);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame([
            'sebelum' => [],
            'sesudah' => [
                'sub_komponen' => '1100',
                'nama_unit' => 'Biro Administrasi Umum',
                'nip' => '197208151999031002',
                'namapejabat' => 'Dr. Pejabat A',
                'alamat' => 'Jl. Willem Iskandar',
                'jabatan' => 'Kepala Biro',
            ],
        ], $log->payload_diff);
    }

    public function test_validation_errors_are_returned_per_field_in_indonesian(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.unit-kerja.store'), [
            'nama_unit' => '',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.nama_unit.0', 'Nama unit wajib diisi.');

        $this->actingAs($admin)->postJson(route('master.unit-kerja.store'), [
            'sub_komponen' => str_repeat('A', 5),
            'nama_unit' => str_repeat('B', 101),
            'nip' => str_repeat('C', 51),
            'namapejabat' => str_repeat('D', 101),
            'alamat' => str_repeat('E', 201),
            'jabatan' => str_repeat('F', 51),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.sub_komponen.0', 'Sub komponen maksimal 4 karakter.')
            ->assertJsonPath('errors.nama_unit.0', 'Nama unit maksimal 100 karakter.')
            ->assertJsonPath('errors.nip.0', 'NIP maksimal 50 karakter.')
            ->assertJsonPath('errors.namapejabat.0', 'Nama pejabat maksimal 100 karakter.')
            ->assertJsonPath('errors.alamat.0', 'Alamat maksimal 200 karakter.')
            ->assertJsonPath('errors.jabatan.0', 'Jabatan maksimal 50 karakter.');
    }

    public function test_admin_can_update(): void
    {
        $unit = UnitKerja::factory()->create(['sub_komponen' => '1100', 'nama_unit' => 'Unit Lama']);

        $this->actingAs($this->admin())->putJson(route('master.unit-kerja.update', $unit), [
            'sub_komponen' => '1101',
            'nama_unit' => 'Unit Baru',
            'nip' => '1234567890',
            'namapejabat' => 'Pejabat Baru',
            'alamat' => 'Alamat Baru',
            'jabatan' => 'Kepala Unit',
            'updated_at' => $unit->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $unit->refresh();
        $this->assertSame('1101', $unit->sub_komponen);
        $this->assertSame('Unit Baru', $unit->nama_unit);
        $this->assertSame('1234567890', $unit->nip);
        $this->assertSame('Pejabat Baru', $unit->namapejabat);
        $this->assertSame('Alamat Baru', $unit->alamat);
        $this->assertSame('Kepala Unit', $unit->jabatan);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $unit->id, 'aksi' => 'UPDATE']);
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $unit = UnitKerja::factory()->create(['sub_komponen' => '1100', 'nama_unit' => 'Unit Lama']);
        $dilihat = $unit->updated_at->toJSON();

        $this->travel(5)->seconds();
        $unit->update(['nama_unit' => 'Unit Diubah Orang Lain']);

        $this->actingAs($this->admin())->putJson(route('master.unit-kerja.update', $unit), [
            'sub_komponen' => '1100',
            'nama_unit' => 'Unit Baru',
            'updated_at' => $dilihat,
        ])->assertConflict()->assertJsonPath('success', false);

        $this->assertSame('Unit Diubah Orang Lain', $unit->fresh()->nama_unit);
    }

    public function test_unused_unit_kerja_is_soft_deleted_and_audited(): void
    {
        $unit = UnitKerja::factory()->create();

        $this->actingAs($this->admin())->deleteJson(route('master.unit-kerja.destroy', $unit))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSoftDeleted($unit);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $unit->id, 'aksi' => 'DELETE']);
    }

    public function test_unit_kerja_in_use_cannot_be_deleted(): void
    {
        $unit = UnitKerja::factory()->create(['nama_unit' => 'Biro AUPK']);
        IkuUnitKerja::factory()->create(['unit_kerja_id' => $unit->id]);

        $this->actingAs($this->admin())->deleteJson(route('master.unit-kerja.destroy', $unit))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Unit kerja "Biro AUPK" masih dipakai oleh 1 data IKU, jadi tidak dapat dihapus.');

        $this->assertNotSoftDeleted($unit);
        $this->assertDatabaseMissing('audit_log', ['entitas_id' => $unit->id, 'aksi' => 'DELETE']);
    }

    public function test_invalid_uuid_in_url_is_not_found(): void
    {
        $this->actingAs($this->admin())->deleteJson('/master/unit-kerja/bukan-uuid')->assertNotFound();
    }
}
