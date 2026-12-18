<?php

namespace Tests\Feature\Master;

use App\Models\AuditLog;
use App\Models\Iku;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\TahunAnggaranAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TahunAnggaranTest extends TestCase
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

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('master.tahun-anggaran.index'))->assertRedirect(route('login'));
        $this->getJson(route('master.tahun-anggaran.data'))->assertUnauthorized();
    }

    public function test_pegawai_is_forbidden_on_every_route(): void
    {
        $tahun = TahunAnggaran::factory()->create(['tahun' => 2026]);
        $user = $this->pegawai();

        $this->actingAs($user)->get(route('master.tahun-anggaran.index'))->assertForbidden();
        $this->actingAs($user)->getJson(route('master.tahun-anggaran.data'))->assertForbidden()
            ->assertJson(['success' => false, 'message' => 'Anda tidak memiliki akses untuk tindakan ini.']);
        $this->actingAs($user)->postJson(route('master.tahun-anggaran.store'), [
            'tahun' => 2027, 'aktif' => false, 'terkunci' => false,
        ])->assertForbidden();
        $this->actingAs($user)->putJson(route('master.tahun-anggaran.update', $tahun), [
            'tahun' => 2027, 'aktif' => false, 'terkunci' => false, 'updated_at' => $tahun->updated_at->toJSON(),
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson(route('master.tahun-anggaran.destroy', $tahun))->assertForbidden();

        $this->assertDatabaseHas('tahun_anggaran', ['id' => $tahun->id, 'tahun' => 2026]);
    }

    public function test_admin_sees_the_page(): void
    {
        $this->actingAs($this->admin())->get(route('master.tahun-anggaran.index'))
            ->assertOk()
            ->assertViewIs('master.tahun-anggaran.index')
            ->assertSee('Tambah Tahun Anggaran');
    }

    public function test_data_endpoint_follows_the_json_contract(): void
    {
        TahunAnggaran::factory()->create(['tahun' => 2027, 'aktif' => false, 'terkunci' => false]);
        TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true, 'terkunci' => true]);

        $this->actingAs($this->admin())->getJson(route('master.tahun-anggaran.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.terpotong', false)
            ->assertJsonPath('data.0.tahun', 2026)
            ->assertJsonFragment(['tahun' => 2026, 'aktif' => true, 'terkunci' => true])
            ->assertJsonStructure(['success', 'message', 'data' => [['id', 'tahun', 'aktif', 'terkunci', 'updated_at']], 'errors']);
    }

    public function test_data_endpoint_query_count_does_not_grow_with_rows(): void
    {
        TahunAnggaran::factory()->count(30)->create();
        $admin = $this->admin();

        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('master.tahun-anggaran.data'))->assertOk();

        // 1 query daftar; sisanya auth. Tidak bertambah per baris.
        $this->assertLessThanOrEqual(3, count(DB::getQueryLog()));
    }

    public function test_admin_can_create_and_it_is_audited(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.tahun-anggaran.store'), [
            'tahun' => 2027, 'aktif' => false, 'terkunci' => false,
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Tahun anggaran 2027 berhasil ditambahkan.');

        $tahun = TahunAnggaran::where('tahun', 2027)->firstOrFail();
        $log = AuditLog::where('entitas_id', $tahun->id)->where('aksi', 'CREATE')->firstOrFail();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(2027, $log->payload_diff['sesudah']['tahun']);
    }

    public function test_only_one_year_is_active_and_cache_is_refreshed(): void
    {
        $lama = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        $admin = $this->admin();

        // Isi cache lebih dulu agar pembersihan cache teruji.
        $this->assertCount(1, app(TahunAnggaranAktif::class)->daftar());

        $this->actingAs($admin)->postJson(route('master.tahun-anggaran.store'), [
            'tahun' => 2027, 'aktif' => true, 'terkunci' => false,
        ])->assertCreated();

        $baru = TahunAnggaran::where('tahun', 2027)->firstOrFail();
        $this->assertTrue($baru->aktif);
        $this->assertFalse($lama->fresh()->aktif);
        $this->assertCount(2, app(TahunAnggaranAktif::class)->daftar());
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $lama->id, 'aksi' => 'UPDATE']);
    }

    public function test_last_active_year_cannot_be_deactivated(): void
    {
        $tahun = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);

        $this->actingAs($this->admin())->putJson(route('master.tahun-anggaran.update', $tahun), [
            'tahun' => 2026, 'aktif' => false, 'terkunci' => false, 'updated_at' => $tahun->updated_at->toJSON(),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.aktif.0', 'Minimal satu tahun anggaran harus berstatus aktif.');

        $this->assertTrue($tahun->fresh()->aktif);
    }

    public function test_validation_errors_are_returned_per_field_in_indonesian(): void
    {
        TahunAnggaran::factory()->create(['tahun' => 2026]);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.tahun-anggaran.store'), [
            'tahun' => '', 'aktif' => false, 'terkunci' => false,
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.tahun.0', 'Tahun anggaran wajib diisi.');

        $this->actingAs($admin)->postJson(route('master.tahun-anggaran.store'), [
            'tahun' => 2026, 'aktif' => false, 'terkunci' => false,
        ])->assertUnprocessable()
            ->assertJsonPath('errors.tahun.0', 'Tahun anggaran ini sudah terdaftar.');

        $this->actingAs($admin)->postJson(route('master.tahun-anggaran.store'), [
            'tahun' => 1999, 'aktif' => false, 'terkunci' => false,
        ])->assertUnprocessable()
            ->assertJsonPath('errors.tahun.0', 'Tahun anggaran harus di antara tahun 2000 dan 2100.');
    }

    public function test_admin_can_update(): void
    {
        $tahun = TahunAnggaran::factory()->create(['tahun' => 2027, 'aktif' => false, 'terkunci' => false]);

        $this->actingAs($this->admin())->putJson(route('master.tahun-anggaran.update', $tahun), [
            'tahun' => 2028, 'aktif' => false, 'terkunci' => true, 'updated_at' => $tahun->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame(2028, $tahun->fresh()->tahun);
        $this->assertTrue($tahun->fresh()->terkunci);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $tahun->id, 'aksi' => 'UPDATE']);
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $tahun = TahunAnggaran::factory()->create(['tahun' => 2027, 'aktif' => false]);
        $dilihat = $tahun->updated_at->toJSON();

        $this->travel(5)->seconds();
        $tahun->update(['terkunci' => true]);

        $this->actingAs($this->admin())->putJson(route('master.tahun-anggaran.update', $tahun), [
            'tahun' => 2027, 'aktif' => false, 'terkunci' => false, 'updated_at' => $dilihat,
        ])->assertConflict()->assertJsonPath('success', false);

        $this->assertTrue($tahun->fresh()->terkunci);
    }

    public function test_unused_inactive_year_can_be_deleted_and_is_audited(): void
    {
        $tahun = TahunAnggaran::factory()->create(['tahun' => 2029, 'aktif' => false]);

        $this->actingAs($this->admin())->deleteJson(route('master.tahun-anggaran.destroy', $tahun))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseMissing('tahun_anggaran', ['id' => $tahun->id]);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $tahun->id, 'aksi' => 'DELETE']);
    }

    public function test_active_year_cannot_be_deleted(): void
    {
        $tahun = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);

        $this->actingAs($this->admin())->deleteJson(route('master.tahun-anggaran.destroy', $tahun))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Tahun anggaran 2026 sedang aktif, jadi tidak dapat dihapus. Jadikan tahun lain aktif terlebih dahulu.');

        $this->assertDatabaseHas('tahun_anggaran', ['id' => $tahun->id]);
    }

    public function test_year_in_use_cannot_be_deleted(): void
    {
        $tahun = TahunAnggaran::factory()->create(['tahun' => 2027, 'aktif' => false]);
        Iku::factory()->create(['tahun_anggaran_id' => $tahun->id]);

        $this->actingAs($this->admin())->deleteJson(route('master.tahun-anggaran.destroy', $tahun))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Tahun anggaran 2027 masih dipakai oleh 1 IKU, jadi tidak dapat dihapus.');

        $this->assertDatabaseHas('tahun_anggaran', ['id' => $tahun->id]);
        $this->assertDatabaseMissing('audit_log', ['entitas_id' => $tahun->id, 'aksi' => 'DELETE']);
    }

    public function test_invalid_uuid_in_url_is_not_found(): void
    {
        $this->actingAs($this->admin())->deleteJson('/master/tahun-anggaran/bukan-uuid')->assertNotFound();
    }
}
