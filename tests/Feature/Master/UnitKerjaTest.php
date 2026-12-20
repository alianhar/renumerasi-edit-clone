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

    public function test_schema_uses_original_kode_unit_and_nama_unit_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('unit_kerja', [
            'id', 'kode_unit', 'nama_unit', 'created_at', 'updated_at', 'deleted_at',
        ]));
        foreach (['sub_komponen', 'nip', 'namapejabat', 'alamat', 'jabatan'] as $kolom) {
            $this->assertFalse(Schema::hasColumn('unit_kerja', $kolom));
        }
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
            'kode_unit' => 'UK-X', 'nama_unit' => 'Unit X',
        ])->assertForbidden();
        $this->actingAs($user)->putJson(route('master.unit-kerja.update', $unit), [
            'kode_unit' => 'UK-Y', 'nama_unit' => 'Unit Y', 'updated_at' => $unit->updated_at->toJSON(),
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
        UnitKerja::factory()->create(['kode_unit' => 'BIRO-AUPK', 'nama_unit' => 'Biro AUPK']);

        $this->actingAs($this->admin())->getJson(route('master.unit-kerja.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.terpotong', false)
            ->assertJsonFragment(['kode_unit' => 'BIRO-AUPK', 'nama_unit' => 'Biro AUPK'])
            ->assertJsonStructure(['success', 'message', 'data' => [['id', 'kode_unit', 'nama_unit', 'updated_at']], 'errors']);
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
            'kode_unit' => '  BIRO-AUPK  ',
            'nama_unit' => '  Biro Administrasi Umum  ',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Unit kerja "Biro Administrasi Umum" berhasil ditambahkan.');

        $unit = UnitKerja::where('kode_unit', 'BIRO-AUPK')->firstOrFail();
        $log = AuditLog::where('entitas_id', $unit->id)->where('aksi', 'CREATE')->firstOrFail();

        $this->assertSame('Biro Administrasi Umum', $unit->nama_unit);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(['sebelum' => [], 'sesudah' => ['kode_unit' => 'BIRO-AUPK', 'nama_unit' => 'Biro Administrasi Umum']], $log->payload_diff);
    }

    public function test_validation_errors_are_returned_per_field_in_indonesian(): void
    {
        UnitKerja::factory()->create(['kode_unit' => 'BIRO-AUPK']);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.unit-kerja.store'), [
            'kode_unit' => '', 'nama_unit' => '',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.kode_unit.0', 'Kode unit wajib diisi.')
            ->assertJsonPath('errors.nama_unit.0', 'Nama unit wajib diisi.');

        $this->actingAs($admin)->postJson(route('master.unit-kerja.store'), [
            'kode_unit' => 'BIRO-AUPK', 'nama_unit' => 'Unit Baru',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.kode_unit.0', 'Kode unit ini sudah ada (mungkin pada data yang pernah dihapus).');

        $this->actingAs($admin)->postJson(route('master.unit-kerja.store'), [
            'kode_unit' => str_repeat('A', 31), 'nama_unit' => str_repeat('B', 151),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.kode_unit.0', 'Kode unit maksimal 30 karakter.')
            ->assertJsonPath('errors.nama_unit.0', 'Nama unit maksimal 150 karakter.');
    }

    public function test_admin_can_update(): void
    {
        $unit = UnitKerja::factory()->create(['kode_unit' => 'UK-01', 'nama_unit' => 'Unit Lama']);

        $this->actingAs($this->admin())->putJson(route('master.unit-kerja.update', $unit), [
            'kode_unit' => 'UK-02',
            'nama_unit' => 'Unit Baru',
            'updated_at' => $unit->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame('UK-02', $unit->fresh()->kode_unit);
        $this->assertSame('Unit Baru', $unit->fresh()->nama_unit);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $unit->id, 'aksi' => 'UPDATE']);
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $unit = UnitKerja::factory()->create(['kode_unit' => 'UK-01', 'nama_unit' => 'Unit Lama']);
        $dilihat = $unit->updated_at->toJSON();

        $this->travel(5)->seconds();
        $unit->update(['nama_unit' => 'Unit Diubah Orang Lain']);

        $this->actingAs($this->admin())->putJson(route('master.unit-kerja.update', $unit), [
            'kode_unit' => 'UK-01',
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
