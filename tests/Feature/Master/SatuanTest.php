<?php

namespace Tests\Feature\Master;

use App\Models\AuditLog;
use App\Models\Iku;
use App\Models\Satuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Contoh rujukan test modul: otorisasi dua arah, kontrak JSON, validasi, optimistic lock,
 * audit log, aturan hapus, dan batas jumlah query.
 */
class SatuanTest extends TestCase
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
        $this->get(route('master.satuan.index'))->assertRedirect(route('login'));
        $this->getJson(route('master.satuan.data'))->assertUnauthorized();
    }

    public function test_pegawai_is_forbidden_on_every_route(): void
    {
        $satuan = Satuan::factory()->create();
        $user = $this->pegawai();

        $this->actingAs($user)->get(route('master.satuan.index'))->assertForbidden();
        $this->actingAs($user)->getJson(route('master.satuan.data'))->assertForbidden()
            ->assertJson(['success' => false, 'message' => 'Anda tidak memiliki akses untuk tindakan ini.']);
        $this->actingAs($user)->postJson(route('master.satuan.store'), ['nama_satuan' => 'X'])->assertForbidden();
        $this->actingAs($user)->putJson(route('master.satuan.update', $satuan), [
            'nama_satuan' => 'Y', 'updated_at' => $satuan->updated_at->toJSON(),
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson(route('master.satuan.destroy', $satuan))->assertForbidden();

        $this->assertDatabaseHas('satuan', ['id' => $satuan->id, 'deleted_at' => null]);
    }

    public function test_admin_sees_the_page(): void
    {
        $this->actingAs($this->admin())->get(route('master.satuan.index'))
            ->assertOk()
            ->assertViewIs('master.satuan.index')
            ->assertSee('Tambah Satuan');
    }

    public function test_data_endpoint_follows_the_json_contract(): void
    {
        $satuan = Satuan::factory()->create(['nama_satuan' => 'Persen (%)']);
        Iku::factory()->count(2)->create(['satuan_id' => $satuan->id]);

        $this->actingAs($this->admin())->getJson(route('master.satuan.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.terpotong', false)
            ->assertJsonFragment(['nama_satuan' => 'Persen (%)', 'jumlah_iku' => 2])
            ->assertJsonStructure(['success', 'message', 'data' => [['id', 'nama_satuan', 'keterangan', 'jumlah_iku', 'updated_at']], 'errors']);
    }

    public function test_keterangan_is_optional_and_saved(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.satuan.store'), ['nama_satuan' => 'Tanpa Keterangan', 'keterangan' => ''])
            ->assertCreated();
        $this->assertNull(Satuan::where('nama_satuan', 'Tanpa Keterangan')->value('keterangan'));

        $this->actingAs($admin)->postJson(route('master.satuan.store'), [
            'nama_satuan' => 'Bulan',
            'keterangan' => '  Semakin kecil semakin baik.  ',
        ])->assertCreated();
        $this->assertSame('Semakin kecil semakin baik.', Satuan::where('nama_satuan', 'Bulan')->value('keterangan'));

        $this->actingAs($admin)->postJson(route('master.satuan.store'), [
            'nama_satuan' => 'Terlalu Panjang',
            'keterangan' => str_repeat('a', 501),
        ])->assertUnprocessable()->assertJsonPath('errors.keterangan.0', 'Keterangan maksimal 500 karakter.');
    }

    public function test_data_endpoint_query_count_does_not_grow_with_rows(): void
    {
        Satuan::factory()->count(30)->create();
        $admin = $this->admin();

        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('master.satuan.data'))->assertOk();

        // 1 query daftar + withCount dalam query yang sama; sisanya auth. Tidak bertambah per baris.
        $this->assertLessThanOrEqual(3, count(DB::getQueryLog()));
    }

    public function test_admin_can_create_and_it_is_audited(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.satuan.store'), ['nama_satuan' => '  Orang  '])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Satuan "Orang" berhasil ditambahkan.');

        $satuan = Satuan::where('nama_satuan', 'Orang')->firstOrFail();
        $log = AuditLog::where('entitas_id', $satuan->id)->firstOrFail();

        $this->assertSame('CREATE', $log->aksi);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(['sebelum' => [], 'sesudah' => ['nama_satuan' => 'Orang']], $log->payload_diff);
    }

    public function test_validation_errors_are_returned_per_field_in_indonesian(): void
    {
        Satuan::factory()->create(['nama_satuan' => 'Rupiah (Rp)']);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.satuan.store'), ['nama_satuan' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.nama_satuan.0', 'Nama satuan wajib diisi.');

        $this->actingAs($admin)->postJson(route('master.satuan.store'), ['nama_satuan' => 'Rupiah (Rp)'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama_satuan.0', 'Nama satuan ini sudah ada (mungkin pada data yang pernah dihapus).');
    }

    public function test_admin_can_update(): void
    {
        $satuan = Satuan::factory()->create(['nama_satuan' => 'Prodi']);

        $this->actingAs($this->admin())->putJson(route('master.satuan.update', $satuan), [
            'nama_satuan' => 'Program Studi',
            'updated_at' => $satuan->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame('Program Studi', $satuan->fresh()->nama_satuan);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $satuan->id, 'aksi' => 'UPDATE']);
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $satuan = Satuan::factory()->create(['nama_satuan' => 'Prodi']);
        $dilihat = $satuan->updated_at->toJSON();

        // Pengguna lain mengubah lebih dulu.
        $this->travel(5)->seconds();
        $satuan->update(['nama_satuan' => 'Prodi Baru']);

        $this->actingAs($this->admin())->putJson(route('master.satuan.update', $satuan), [
            'nama_satuan' => 'Program Studi',
            'updated_at' => $dilihat,
        ])->assertConflict()->assertJsonPath('success', false);

        $this->assertSame('Prodi Baru', $satuan->fresh()->nama_satuan);
    }

    public function test_unused_satuan_is_soft_deleted_and_audited(): void
    {
        $satuan = Satuan::factory()->create();

        $this->actingAs($this->admin())->deleteJson(route('master.satuan.destroy', $satuan))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSoftDeleted($satuan);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $satuan->id, 'aksi' => 'DELETE']);
    }

    public function test_satuan_in_use_cannot_be_deleted(): void
    {
        $satuan = Satuan::factory()->create(['nama_satuan' => 'Persen (%)']);
        Iku::factory()->create(['satuan_id' => $satuan->id]);

        $this->actingAs($this->admin())->deleteJson(route('master.satuan.destroy', $satuan))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Satuan "Persen (%)" masih dipakai oleh 1 IKU, jadi tidak dapat dihapus.');

        $this->assertNotSoftDeleted($satuan);
        $this->assertDatabaseMissing('audit_log', ['entitas_id' => $satuan->id, 'aksi' => 'DELETE']);
    }

    public function test_invalid_uuid_in_url_is_not_found(): void
    {
        $this->actingAs($this->admin())->deleteJson('/master/satuan/bukan-uuid')->assertNotFound();
    }
}
