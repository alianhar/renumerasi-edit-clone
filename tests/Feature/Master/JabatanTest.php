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

    public function test_schema_matches_mstjabatan_with_laravel_conventions(): void
    {
        $this->assertTrue(Schema::hasColumns('jabatan', [
            'id', 'kodejab', 'namajab', 'klasifikasi', 'grade_remunerasi_id', 'jv',
            'created_at', 'updated_at', 'deleted_at',
        ]));
        $this->assertFalse(Schema::hasColumn('jabatan', 'kode_jabatan'));
        $this->assertFalse(Schema::hasColumn('jabatan', 'nama_jabatan'));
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
            'kodejab' => 'J999', 'namajab' => 'Jabatan X',
        ])->assertForbidden();
        $this->actingAs($user)->putJson(route('master.jabatan.update', $jabatan), [
            'kodejab' => 'J998', 'namajab' => 'Jabatan Y', 'updated_at' => $jabatan->updated_at->toJSON(),
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson(route('master.jabatan.destroy', $jabatan))->assertForbidden();

        $this->assertDatabaseHas('jabatan', ['id' => $jabatan->id, 'deleted_at' => null]);
    }

    public function test_admin_sees_the_page(): void
    {
        $this->actingAs($this->admin())->get(route('master.jabatan.index'))
            ->assertOk()
            ->assertViewIs('master.jabatan.index')
            ->assertSee('Tambah Jabatan');
    }

    public function test_data_endpoint_follows_the_json_contract(): void
    {
        Jabatan::factory()->create([
            'kodejab' => 'J001',
            'namajab' => 'Wakil Rektor Bidang AUPK',
            'klasifikasi' => 'Struktural',
        ]);

        $this->actingAs($this->admin())->getJson(route('master.jabatan.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.terpotong', false)
            ->assertJsonFragment([
                'kodejab' => 'J001',
                'namajab' => 'Wakil Rektor Bidang AUPK',
                'klasifikasi' => 'Struktural',
            ])
            ->assertJsonStructure(['success', 'message', 'data' => [[
                'id', 'kodejab', 'namajab', 'klasifikasi', 'grade_remunerasi_id', 'grade', 'jv', 'updated_at',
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
            'kodejab' => ' J001 ',
            'namajab' => '  Wakil Rektor Bidang AUPK  ',
            'klasifikasi' => ' Struktural ',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Jabatan "Wakil Rektor Bidang AUPK" berhasil ditambahkan.');

        $jabatan = Jabatan::where('kodejab', 'J001')->firstOrFail();
        $log = AuditLog::where('entitas_id', $jabatan->id)->where('aksi', 'CREATE')->firstOrFail();

        $this->assertSame('Wakil Rektor Bidang AUPK', $jabatan->namajab);
        $this->assertSame('Struktural', $jabatan->klasifikasi);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame([
            'sebelum' => [],
            'sesudah' => [
                'kodejab' => 'J001',
                'namajab' => 'Wakil Rektor Bidang AUPK',
                'klasifikasi' => 'Struktural',
            ],
        ], $log->payload_diff);
    }

    public function test_validation_errors_are_returned_per_field_in_indonesian(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.jabatan.store'), [
            'namajab' => '',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.namajab.0', 'Nama jabatan wajib diisi.');

        $this->actingAs($admin)->postJson(route('master.jabatan.store'), [
            'kodejab' => str_repeat('A', 6),
            'namajab' => str_repeat('B', 101),
            'klasifikasi' => str_repeat('C', 51),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.kodejab.0', 'Kode jabatan maksimal 5 karakter.')
            ->assertJsonPath('errors.namajab.0', 'Nama jabatan maksimal 100 karakter.')
            ->assertJsonPath('errors.klasifikasi.0', 'Klasifikasi maksimal 50 karakter.');
    }

    public function test_admin_can_update(): void
    {
        $jabatan = Jabatan::factory()->create(['kodejab' => 'J001', 'namajab' => 'Jabatan Lama']);

        $this->actingAs($this->admin())->putJson(route('master.jabatan.update', $jabatan), [
            'kodejab' => 'J002',
            'namajab' => 'Jabatan Baru',
            'klasifikasi' => 'Fungsional',
            'updated_at' => $jabatan->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $jabatan->refresh();
        $this->assertSame('J002', $jabatan->kodejab);
        $this->assertSame('Jabatan Baru', $jabatan->namajab);
        $this->assertSame('Fungsional', $jabatan->klasifikasi);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $jabatan->id, 'aksi' => 'UPDATE']);
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $jabatan = Jabatan::factory()->create(['kodejab' => 'J001', 'namajab' => 'Jabatan Lama']);
        $dilihat = $jabatan->updated_at->toJSON();

        $this->travel(5)->seconds();
        $jabatan->update(['namajab' => 'Jabatan Diubah Orang Lain']);

        $this->actingAs($this->admin())->putJson(route('master.jabatan.update', $jabatan), [
            'kodejab' => 'J001',
            'namajab' => 'Jabatan Baru',
            'updated_at' => $dilihat,
        ])->assertConflict()->assertJsonPath('success', false);

        $this->assertSame('Jabatan Diubah Orang Lain', $jabatan->fresh()->namajab);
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
        $jabatan = Jabatan::factory()->create(['namajab' => 'Dekan Fakultas']);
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
