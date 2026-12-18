<?php

namespace Tests\Feature\Master;

use App\Models\AuditLog;
use App\Models\Iki;
use App\Models\IkiSistemBukti;
use App\Models\Iku;
use App\Models\SumberSistem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SumberSistemTest extends TestCase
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
        $this->get(route('master.sumber-sistem.index'))->assertRedirect(route('login'));
        $this->getJson(route('master.sumber-sistem.data'))->assertUnauthorized();
    }

    public function test_pegawai_is_forbidden_on_every_route(): void
    {
        $sumber = SumberSistem::factory()->create();
        $user = $this->pegawai();

        $this->actingAs($user)->get(route('master.sumber-sistem.index'))->assertForbidden();
        $this->actingAs($user)->getJson(route('master.sumber-sistem.data'))->assertForbidden()
            ->assertJson(['success' => false, 'message' => 'Anda tidak memiliki akses untuk tindakan ini.']);
        $this->actingAs($user)->postJson(route('master.sumber-sistem.store'), [
            'nama' => 'Sistem X',
        ])->assertForbidden();
        $this->actingAs($user)->putJson(route('master.sumber-sistem.update', $sumber), [
            'nama' => 'Sistem Y', 'updated_at' => $sumber->updated_at->toJSON(),
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson(route('master.sumber-sistem.destroy', $sumber))->assertForbidden();

        $this->assertDatabaseHas('sumber_sistem', ['id' => $sumber->id, 'deleted_at' => null]);
    }

    public function test_admin_sees_the_page(): void
    {
        $this->actingAs($this->admin())->get(route('master.sumber-sistem.index'))
            ->assertOk()
            ->assertViewIs('master.sumber-sistem.index')
            ->assertSee('Tambah Sumber Sistem');
    }

    public function test_data_endpoint_follows_the_json_contract(): void
    {
        SumberSistem::factory()->create(['nama' => 'SIAKAD', 'link' => 'https://siakad.uinsu.ac.id']);

        $this->actingAs($this->admin())->getJson(route('master.sumber-sistem.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.terpotong', false)
            ->assertJsonFragment(['nama' => 'SIAKAD', 'link' => 'https://siakad.uinsu.ac.id'])
            ->assertJsonStructure(['success', 'message', 'data' => [['id', 'nama', 'link', 'updated_at']], 'errors']);
    }

    public function test_data_endpoint_query_count_does_not_grow_with_rows(): void
    {
        SumberSistem::factory()->count(30)->create();
        $admin = $this->admin();

        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('master.sumber-sistem.data'))->assertOk();

        // 1 query daftar; sisanya auth. Tidak bertambah per baris.
        $this->assertLessThanOrEqual(3, count(DB::getQueryLog()));
    }

    public function test_admin_can_create_without_link_and_it_is_audited(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.sumber-sistem.store'), [
            'nama' => '  SIAKAD  ',
            'link' => '   ',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Sumber sistem "SIAKAD" berhasil ditambahkan.');

        $sumber = SumberSistem::where('nama', 'SIAKAD')->firstOrFail();
        $log = AuditLog::where('entitas_id', $sumber->id)->where('aksi', 'CREATE')->firstOrFail();

        $this->assertNull($sumber->link);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(['sebelum' => [], 'sesudah' => ['nama' => 'SIAKAD']], $log->payload_diff);
    }

    public function test_admin_can_create_with_valid_link(): void
    {
        $this->actingAs($this->admin())->postJson(route('master.sumber-sistem.store'), [
            'nama' => 'SIAKAD',
            'link' => 'https://siakad.uinsu.ac.id/login',
        ])->assertCreated();

        $this->assertSame('https://siakad.uinsu.ac.id/login', SumberSistem::where('nama', 'SIAKAD')->value('link'));
    }

    public function test_validation_errors_are_returned_per_field_in_indonesian(): void
    {
        SumberSistem::factory()->create(['nama' => 'SIAKAD']);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.sumber-sistem.store'), ['nama' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.nama.0', 'Nama sumber sistem wajib diisi.');

        $this->actingAs($admin)->postJson(route('master.sumber-sistem.store'), ['nama' => 'SIAKAD'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama.0', 'Nama sumber sistem ini sudah ada (mungkin pada data yang pernah dihapus).');

        $this->actingAs($admin)->postJson(route('master.sumber-sistem.store'), [
            'nama' => 'Sistem Baru',
            'link' => 'javascript:alert(1)',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.link.0', 'Tautan harus berupa alamat web yang diawali http:// atau https://.');

        $this->actingAs($admin)->postJson(route('master.sumber-sistem.store'), [
            'nama' => 'Sistem Lain',
            'link' => 'ftp://contoh.ac.id',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.link.0', 'Tautan harus berupa alamat web yang diawali http:// atau https://.');
    }

    public function test_admin_can_update_and_clear_link(): void
    {
        $sumber = SumberSistem::factory()->create(['nama' => 'SIAKAD', 'link' => 'https://lama.uinsu.ac.id']);

        $this->actingAs($this->admin())->putJson(route('master.sumber-sistem.update', $sumber), [
            'nama' => 'SIAKAD Baru',
            'link' => 'https://baru.uinsu.ac.id',
            'updated_at' => $sumber->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame('SIAKAD Baru', $sumber->fresh()->nama);
        $this->assertSame('https://baru.uinsu.ac.id', $sumber->fresh()->link);

        $updatedAt = $sumber->fresh()->updated_at->toJSON();
        $this->actingAs($this->admin())->putJson(route('master.sumber-sistem.update', $sumber), [
            'nama' => 'SIAKAD Baru',
            'link' => '',
            'updated_at' => $updatedAt,
        ])->assertOk();

        $this->assertNull($sumber->fresh()->link);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $sumber->id, 'aksi' => 'UPDATE']);
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $sumber = SumberSistem::factory()->create(['nama' => 'SIAKAD']);
        $dilihat = $sumber->updated_at->toJSON();

        $this->travel(5)->seconds();
        $sumber->update(['nama' => 'SIAKAD Diubah Orang Lain']);

        $this->actingAs($this->admin())->putJson(route('master.sumber-sistem.update', $sumber), [
            'nama' => 'SIAKAD Baru',
            'updated_at' => $dilihat,
        ])->assertConflict()->assertJsonPath('success', false);

        $this->assertSame('SIAKAD Diubah Orang Lain', $sumber->fresh()->nama);
    }

    public function test_unused_sumber_sistem_is_soft_deleted_and_audited(): void
    {
        $sumber = SumberSistem::factory()->create();

        $this->actingAs($this->admin())->deleteJson(route('master.sumber-sistem.destroy', $sumber))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSoftDeleted($sumber);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $sumber->id, 'aksi' => 'DELETE']);
    }

    public function test_sumber_sistem_used_by_iku_cannot_be_deleted(): void
    {
        $sumber = SumberSistem::factory()->create(['nama' => 'SIAKAD']);
        $iku = Iku::factory()->create();
        $iku->sumberSistem()->attach($sumber->id);

        $this->actingAs($this->admin())->deleteJson(route('master.sumber-sistem.destroy', $sumber))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Sumber sistem "SIAKAD" masih dipakai oleh 1 data IKU atau IKI, jadi tidak dapat dihapus.');

        $this->assertNotSoftDeleted($sumber);
        $this->assertDatabaseMissing('audit_log', ['entitas_id' => $sumber->id, 'aksi' => 'DELETE']);
    }

    public function test_sumber_sistem_used_by_iki_cannot_be_deleted(): void
    {
        $sumber = SumberSistem::factory()->create(['nama' => 'SIAKAD']);
        IkiSistemBukti::create([
            'iki_id' => Iki::factory()->create()->id,
            'sumber_sistem_id' => $sumber->id,
        ]);

        $this->actingAs($this->admin())->deleteJson(route('master.sumber-sistem.destroy', $sumber))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Sumber sistem "SIAKAD" masih dipakai oleh 1 data IKU atau IKI, jadi tidak dapat dihapus.');

        $this->assertNotSoftDeleted($sumber);
    }

    public function test_invalid_uuid_in_url_is_not_found(): void
    {
        $this->actingAs($this->admin())->deleteJson('/master/sumber-sistem/bukan-uuid')->assertNotFound();
    }
}
