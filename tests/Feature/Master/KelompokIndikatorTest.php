<?php

namespace Tests\Feature\Master;

use App\Models\AuditLog;
use App\Models\Iku;
use App\Models\KelompokIndikator;
use App\Models\SasaranIndikator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KelompokIndikatorTest extends TestCase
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
        $this->get(route('master.kelompok-indikator.index'))->assertRedirect(route('login'));
        $this->getJson(route('master.kelompok-indikator.data'))->assertUnauthorized();
    }

    public function test_pegawai_is_forbidden_on_every_route(): void
    {
        $item = KelompokIndikator::factory()->create();
        $user = $this->pegawai();

        $this->actingAs($user)->get(route('master.kelompok-indikator.index'))->assertForbidden();
        $this->actingAs($user)->getJson(route('master.kelompok-indikator.data'))->assertForbidden();
        $this->actingAs($user)->postJson(route('master.kelompok-indikator.store'), ['nama' => 'X'])->assertForbidden();
        $this->actingAs($user)->putJson(route('master.kelompok-indikator.update', $item), [
            'nama' => 'Y', 'updated_at' => $item->updated_at->toJSON(),
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson(route('master.kelompok-indikator.destroy', $item))->assertForbidden();

        $this->assertDatabaseHas('kelompok_indikator', ['id' => $item->id, 'deleted_at' => null]);
    }

    public function test_admin_sees_the_page(): void
    {
        $this->actingAs($this->admin())->get(route('master.kelompok-indikator.index'))
            ->assertOk()
            ->assertViewIs('master.kelompok-indikator.index')
            ->assertSee('Tambah Kelompok Indikator');
    }

    public function test_data_endpoint_follows_the_json_contract(): void
    {
        KelompokIndikator::factory()->create(['nama' => 'Kelompok Uji A']);

        $this->actingAs($this->admin())->getJson(route('master.kelompok-indikator.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.terpotong', false)
            ->assertJsonFragment(['nama' => 'Kelompok Uji A'])
            ->assertJsonStructure(['success', 'message', 'data' => [['id', 'nama', 'updated_at']], 'errors']);
    }

    public function test_data_endpoint_query_count_does_not_grow_with_rows(): void
    {
        KelompokIndikator::factory()->count(30)->create();
        $admin = $this->admin();

        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('master.kelompok-indikator.data'))->assertOk();

        $this->assertLessThanOrEqual(3, count(DB::getQueryLog()));
    }

    public function test_admin_can_create_and_it_is_audited(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.kelompok-indikator.store'), ['nama' => '  Kelompok Uji Baru  '])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Kelompok indikator "Kelompok Uji Baru" berhasil ditambahkan.');

        $item = KelompokIndikator::where('nama', 'Kelompok Uji Baru')->firstOrFail();
        $log = AuditLog::where('entitas_id', $item->id)->firstOrFail();

        $this->assertSame('CREATE', $log->aksi);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(['sebelum' => [], 'sesudah' => ['nama' => 'Kelompok Uji Baru']], $log->payload_diff);
    }

    public function test_validation_errors_are_returned_per_field_in_indonesian(): void
    {
        KelompokIndikator::factory()->create(['nama' => 'Sudah Ada']);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.kelompok-indikator.store'), ['nama' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.nama.0', 'Nama kelompok indikator wajib diisi.');

        $this->actingAs($admin)->postJson(route('master.kelompok-indikator.store'), ['nama' => 'Sudah Ada'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama.0', 'Kelompok indikator ini sudah ada (mungkin pada data yang pernah dihapus).');

        $this->actingAs($admin)->postJson(route('master.kelompok-indikator.store'), ['nama' => str_repeat('a', 150 + 1)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama.0', 'Nama kelompok indikator maksimal 150 karakter.');
    }

    public function test_admin_can_update(): void
    {
        $item = KelompokIndikator::factory()->create(['nama' => 'Nama Lama']);

        $this->actingAs($this->admin())->putJson(route('master.kelompok-indikator.update', $item), [
            'nama' => 'Nama Baru',
            'updated_at' => $item->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame('Nama Baru', $item->fresh()->nama);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $item->id, 'aksi' => 'UPDATE']);
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $item = KelompokIndikator::factory()->create(['nama' => 'Nama Lama']);
        $dilihat = $item->updated_at->toJSON();

        $this->travel(5)->seconds();
        $item->update(['nama' => 'Diubah Orang Lain']);

        $this->actingAs($this->admin())->putJson(route('master.kelompok-indikator.update', $item), [
            'nama' => 'Perubahan Saya',
            'updated_at' => $dilihat,
        ])->assertConflict()->assertJsonPath('success', false);

        $this->assertSame('Diubah Orang Lain', $item->fresh()->nama);
    }

    public function test_unused_item_is_soft_deleted_and_audited(): void
    {
        $item = KelompokIndikator::factory()->create();

        $this->actingAs($this->admin())->deleteJson(route('master.kelompok-indikator.destroy', $item))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSoftDeleted($item);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $item->id, 'aksi' => 'DELETE']);
    }

    public function test_item_in_use_cannot_be_deleted(): void
    {
        $item = KelompokIndikator::factory()->create(['nama' => 'Sedang Dipakai']);
        Iku::factory()->create(['kelompok_indikator_id' => $item->id]);

        $this->actingAs($this->admin())->deleteJson(route('master.kelompok-indikator.destroy', $item))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kelompok indikator "Sedang Dipakai" masih dipakai oleh 1 IKU, jadi tidak dapat dihapus.');

        $this->assertNotSoftDeleted($item);
        $this->assertDatabaseMissing('audit_log', ['entitas_id' => $item->id, 'aksi' => 'DELETE']);
    }

    public function test_item_in_use_by_sasaran_indikator_cannot_be_deleted(): void
    {
        $item = KelompokIndikator::factory()->create(['nama' => 'Dipakai Sasaran']);
        SasaranIndikator::factory()->create(['kelompok_indikator_id' => $item->id]);

        $this->actingAs($this->admin())->deleteJson(route('master.kelompok-indikator.destroy', $item))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kelompok indikator "Dipakai Sasaran" masih dipakai oleh 1 sasaran indikator, jadi tidak dapat dihapus.');

        $this->assertNotSoftDeleted($item);
        $this->assertDatabaseMissing('audit_log', ['entitas_id' => $item->id, 'aksi' => 'DELETE']);
    }

    public function test_invalid_uuid_in_url_is_not_found(): void
    {
        $this->actingAs($this->admin())->deleteJson('/master/kelompok-indikator/bukan-uuid')->assertNotFound();
    }
}
