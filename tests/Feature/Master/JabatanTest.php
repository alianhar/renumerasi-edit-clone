<?php

namespace Tests\Feature\Master;

use App\Enums\LevelPic;
use App\Models\AuditLog;
use App\Models\Iku;
use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JabatanTest extends TestCase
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

    public function test_schema_has_original_columns_and_klasifikasi(): void
    {
        $this->assertTrue(Schema::hasColumns('jabatan', [
            'id', 'kode_jabatan', 'nama_jabatan', 'klasifikasi', 'grade_remunerasi_id', 'jv',
            'created_at', 'updated_at', 'deleted_at',
        ]));
        $this->assertFalse(Schema::hasColumn('jabatan', 'kodejab'));
        $this->assertFalse(Schema::hasColumn('jabatan', 'namajab'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('master.jabatan.index'))->assertRedirect(route('login'));
        $this->getJson(route('master.jabatan.data'))->assertUnauthorized();
    }

    public function test_pegawai_is_forbidden_on_every_route(): void
    {
        $jabatan = Jabatan::factory()->create();
        $user = $this->pegawai();

        $this->actingAs($user)->get(route('master.jabatan.index'))->assertForbidden();
        $this->actingAs($user)->getJson(route('master.jabatan.data'))->assertForbidden()
            ->assertJson(['success' => false, 'message' => 'Anda tidak memiliki akses untuk tindakan ini.']);
        $this->actingAs($user)->postJson(route('master.jabatan.store'), [
            'kode_jabatan' => 'JBT-X', 'nama_jabatan' => 'Jabatan X',
        ])->assertForbidden();
        $this->actingAs($user)->putJson(route('master.jabatan.update', $jabatan), [
            'kode_jabatan' => 'JBT-Y', 'nama_jabatan' => 'Jabatan Y', 'updated_at' => $jabatan->updated_at->toJSON(),
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson(route('master.jabatan.destroy', $jabatan))->assertForbidden();

        $this->assertDatabaseHas('jabatan', ['id' => $jabatan->id, 'deleted_at' => null]);
    }

    public function test_admin_sees_the_page(): void
    {
        $this->actingAs($this->admin())->get(route('master.jabatan.index'))
            ->assertOk()
            ->assertViewIs('master.jabatan.index')
            ->assertSee('Tambah Jabatan')
            ->assertSee('value="STRUKTURAL"', false)
            ->assertSee('value="FUNGSIONAL"', false);
    }

    public function test_data_endpoint_follows_the_json_contract(): void
    {
        Jabatan::factory()->create([
            'kode_jabatan' => 'JBT-001',
            'nama_jabatan' => 'Wakil Rektor Bidang AUPK',
            'klasifikasi' => 'STRUKTURAL',
        ]);

        $this->actingAs($this->admin())->getJson(route('master.jabatan.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.terpotong', false)
            ->assertJsonFragment([
                'kode_jabatan' => 'JBT-001',
                'nama_jabatan' => 'Wakil Rektor Bidang AUPK',
                'klasifikasi' => 'STRUKTURAL',
            ])
            ->assertJsonStructure(['success', 'message', 'data' => [[
                'id', 'kode_jabatan', 'nama_jabatan', 'klasifikasi', 'grade_remunerasi_id', 'grade', 'jv', 'updated_at',
            ]], 'errors']);
    }

    public function test_data_endpoint_query_count_does_not_grow_with_rows(): void
    {
        Jabatan::factory()->count(30)->create();
        $admin = $this->admin();

        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('master.jabatan.data'))->assertOk();

        // 1 query daftar; sisanya auth. Tidak bertambah per baris.
        $this->assertLessThanOrEqual(3, count(DB::getQueryLog()));
    }

    public function test_admin_can_create_and_it_is_audited(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.jabatan.store'), [
            'kode_jabatan' => '  JBT-001  ',
            'nama_jabatan' => '  Wakil Rektor Bidang AUPK  ',
            'klasifikasi' => ' STRUKTURAL ',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Jabatan "Wakil Rektor Bidang AUPK" berhasil ditambahkan.');

        $jabatan = Jabatan::where('kode_jabatan', 'JBT-001')->firstOrFail();
        $log = AuditLog::where('entitas_id', $jabatan->id)->where('aksi', 'CREATE')->firstOrFail();

        $this->assertSame('Wakil Rektor Bidang AUPK', $jabatan->nama_jabatan);
        $this->assertSame('STRUKTURAL', $jabatan->klasifikasi);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame([
            'sebelum' => [],
            'sesudah' => [
                'kode_jabatan' => 'JBT-001',
                'nama_jabatan' => 'Wakil Rektor Bidang AUPK',
                'klasifikasi' => 'STRUKTURAL',
            ],
        ], $log->payload_diff);
    }

    public function test_validation_errors_are_returned_per_field_in_indonesian(): void
    {
        Jabatan::factory()->create(['kode_jabatan' => 'JBT-001']);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.jabatan.store'), [
            'kode_jabatan' => '', 'nama_jabatan' => '',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.kode_jabatan.0', 'Kode jabatan wajib diisi.')
            ->assertJsonPath('errors.nama_jabatan.0', 'Nama jabatan wajib diisi.');

        $this->actingAs($admin)->postJson(route('master.jabatan.store'), [
            'kode_jabatan' => 'JBT-001', 'nama_jabatan' => 'Jabatan Baru',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.kode_jabatan.0', 'Kode jabatan ini sudah ada (mungkin pada data yang pernah dihapus).');

        $this->actingAs($admin)->postJson(route('master.jabatan.store'), [
            'kode_jabatan' => str_repeat('A', 31),
            'nama_jabatan' => str_repeat('B', 151),
            'klasifikasi' => 'Pelaksana',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.kode_jabatan.0', 'Kode jabatan maksimal 30 karakter.')
            ->assertJsonPath('errors.nama_jabatan.0', 'Nama jabatan maksimal 150 karakter.')
            ->assertJsonPath('errors.klasifikasi.0', 'Klasifikasi harus STRUKTURAL atau FUNGSIONAL.');
    }

    public function test_admin_can_update(): void
    {
        $jabatan = Jabatan::factory()->create(['kode_jabatan' => 'JBT-001', 'nama_jabatan' => 'Jabatan Lama']);

        $this->actingAs($this->admin())->putJson(route('master.jabatan.update', $jabatan), [
            'kode_jabatan' => 'JBT-002',
            'nama_jabatan' => 'Jabatan Baru',
            'klasifikasi' => 'FUNGSIONAL',
            'updated_at' => $jabatan->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame('JBT-002', $jabatan->fresh()->kode_jabatan);
        $this->assertSame('Jabatan Baru', $jabatan->fresh()->nama_jabatan);
        $this->assertSame('FUNGSIONAL', $jabatan->fresh()->klasifikasi);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $jabatan->id, 'aksi' => 'UPDATE']);
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $jabatan = Jabatan::factory()->create(['kode_jabatan' => 'JBT-001', 'nama_jabatan' => 'Jabatan Lama']);
        $dilihat = $jabatan->updated_at->toJSON();

        $this->travel(5)->seconds();
        $jabatan->update(['nama_jabatan' => 'Jabatan Diubah Orang Lain']);

        $this->actingAs($this->admin())->putJson(route('master.jabatan.update', $jabatan), [
            'kode_jabatan' => 'JBT-001',
            'nama_jabatan' => 'Jabatan Baru',
            'updated_at' => $dilihat,
        ])->assertConflict()->assertJsonPath('success', false);

        $this->assertSame('Jabatan Diubah Orang Lain', $jabatan->fresh()->nama_jabatan);
    }

    public function test_unused_jabatan_is_soft_deleted_and_audited(): void
    {
        $jabatan = Jabatan::factory()->create();

        $this->actingAs($this->admin())->deleteJson(route('master.jabatan.destroy', $jabatan))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSoftDeleted($jabatan);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $jabatan->id, 'aksi' => 'DELETE']);
    }

    public function test_jabatan_in_use_cannot_be_deleted(): void
    {
        $jabatan = Jabatan::factory()->create(['nama_jabatan' => 'Dekan Fakultas']);
        $iku = Iku::factory()->create();
        $iku->jabatanPic()->attach($jabatan->id, ['level_pic' => LevelPic::Pic2->value]);

        $this->actingAs($this->admin())->deleteJson(route('master.jabatan.destroy', $jabatan))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Jabatan "Dekan Fakultas" masih dipakai oleh 1 data IKU, jadi tidak dapat dihapus.');

        $this->assertNotSoftDeleted($jabatan);
        $this->assertDatabaseMissing('audit_log', ['entitas_id' => $jabatan->id, 'aksi' => 'DELETE']);
    }

    public function test_invalid_uuid_in_url_is_not_found(): void
    {
        $this->actingAs($this->admin())->deleteJson('/master/jabatan/bukan-uuid')->assertNotFound();
    }
}
