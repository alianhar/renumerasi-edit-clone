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

class SasaranIndikatorTest extends TestCase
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
        $this->get(route('master.sasaran-indikator.index'))->assertRedirect(route('login'));
        $this->getJson(route('master.sasaran-indikator.data'))->assertUnauthorized();
    }

    public function test_pegawai_is_forbidden_on_every_route(): void
    {
        $item = SasaranIndikator::factory()->create();
        $user = $this->pegawai();

        $this->actingAs($user)->get(route('master.sasaran-indikator.index'))->assertForbidden();
        $this->actingAs($user)->getJson(route('master.sasaran-indikator.data'))->assertForbidden();
        $this->actingAs($user)->postJson(route('master.sasaran-indikator.store'), [
            'kelompok_indikator_id' => $item->kelompok_indikator_id,
            'nama' => 'X',
        ])->assertForbidden();
        $this->actingAs($user)->putJson(route('master.sasaran-indikator.update', $item), [
            'kelompok_indikator_id' => $item->kelompok_indikator_id,
            'nama' => 'Y',
            'updated_at' => $item->updated_at->toJSON(),
        ])->assertForbidden();
        $this->actingAs($user)->deleteJson(route('master.sasaran-indikator.destroy', $item))->assertForbidden();

        $this->assertDatabaseHas('sasaran_indikator', ['id' => $item->id, 'deleted_at' => null]);
    }

    public function test_admin_sees_the_page(): void
    {
        $kelompok = KelompokIndikator::factory()->create(['nama' => 'Kelompok Uji']);

        $this->actingAs($this->admin())->get(route('master.sasaran-indikator.index'))
            ->assertOk()
            ->assertViewIs('master.sasaran-indikator.index')
            ->assertSee('Tambah Sasaran Indikator')
            ->assertSee($kelompok->nama);
    }

    public function test_data_endpoint_follows_the_json_contract(): void
    {
        $kelompok = KelompokIndikator::factory()->create(['nama' => 'Kelompok Uji A']);
        SasaranIndikator::factory()->create([
            'kelompok_indikator_id' => $kelompok->id,
            'nama' => 'Sasaran Uji A',
        ]);

        $this->actingAs($this->admin())->getJson(route('master.sasaran-indikator.data'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.terpotong', false)
            ->assertJsonFragment([
                'kelompok_indikator_id' => $kelompok->id,
                'kelompok_nama' => 'Kelompok Uji A',
                'nama' => 'Sasaran Uji A',
            ])
            ->assertJsonStructure([
                'success', 'message',
                'data' => [['id', 'kelompok_indikator_id', 'kelompok_nama', 'nama', 'updated_at']],
                'errors',
            ]);
    }

    public function test_data_endpoint_query_count_does_not_grow_with_rows(): void
    {
        SasaranIndikator::factory()->count(30)->create();
        $admin = $this->admin();

        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('master.sasaran-indikator.data'))->assertOk();

        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));
    }

    public function test_admin_can_create_and_it_is_audited(): void
    {
        $admin = $this->admin();
        $kelompok = KelompokIndikator::factory()->create();

        $this->actingAs($admin)->postJson(route('master.sasaran-indikator.store'), [
            'kelompok_indikator_id' => $kelompok->id,
            'nama' => '  Sasaran Uji Baru  ',
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Sasaran indikator "Sasaran Uji Baru" berhasil ditambahkan.');

        $item = SasaranIndikator::where('nama', 'Sasaran Uji Baru')->firstOrFail();
        $log = AuditLog::where('entitas_id', $item->id)->firstOrFail();

        $this->assertSame($kelompok->id, $item->kelompok_indikator_id);
        $this->assertSame('CREATE', $log->aksi);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame([
            'sebelum' => [],
            'sesudah' => [
                'kelompok_indikator_id' => $kelompok->id,
                'nama' => 'Sasaran Uji Baru',
            ],
        ], $log->payload_diff);
    }

    public function test_validation_errors_are_returned_per_field_in_indonesian(): void
    {
        $kelompokA = KelompokIndikator::factory()->create();
        $kelompokB = KelompokIndikator::factory()->create();
        SasaranIndikator::factory()->create([
            'kelompok_indikator_id' => $kelompokA->id,
            'nama' => 'Sudah Ada',
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('master.sasaran-indikator.store'), ['nama' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.kelompok_indikator_id.0', 'Kelompok indikator wajib dipilih.')
            ->assertJsonPath('errors.nama.0', 'Sasaran / indikator induk KONKIN wajib diisi.');

        $this->actingAs($admin)->postJson(route('master.sasaran-indikator.store'), [
            'kelompok_indikator_id' => $kelompokA->id,
            'nama' => 'Sudah Ada',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama.0', 'Sasaran indikator ini sudah ada pada kelompok indikator tersebut (mungkin pada data yang pernah dihapus).');

        // Nama sama pada kelompok indikator berbeda diperbolehkan.
        $this->actingAs($admin)->postJson(route('master.sasaran-indikator.store'), [
            'kelompok_indikator_id' => $kelompokB->id,
            'nama' => 'Sudah Ada',
        ])->assertCreated();

        $this->actingAs($admin)->postJson(route('master.sasaran-indikator.store'), [
            'kelompok_indikator_id' => $kelompokA->id,
            'nama' => str_repeat('a', 255 + 1),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama.0', 'Sasaran / indikator induk KONKIN maksimal 255 karakter.');
    }

    public function test_admin_can_update(): void
    {
        $kelompokBaru = KelompokIndikator::factory()->create();
        $item = SasaranIndikator::factory()->create(['nama' => 'Nama Lama']);

        $this->actingAs($this->admin())->putJson(route('master.sasaran-indikator.update', $item), [
            'kelompok_indikator_id' => $kelompokBaru->id,
            'nama' => 'Nama Baru',
            'updated_at' => $item->updated_at->toJSON(),
        ])->assertOk()->assertJsonPath('success', true);

        $item->refresh();
        $this->assertSame($kelompokBaru->id, $item->kelompok_indikator_id);
        $this->assertSame('Nama Baru', $item->nama);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $item->id, 'aksi' => 'UPDATE']);
    }

    public function test_cannot_change_kelompok_when_sasaran_is_in_use_by_iku(): void
    {
        $kelompokBaru = KelompokIndikator::factory()->create();
        $item = SasaranIndikator::factory()->create(['nama' => 'Dipakai IKU']);
        Iku::factory()->create([
            'kelompok_indikator_id' => $item->kelompok_indikator_id,
            'sasaran_indikator_id' => $item->id,
        ]);

        $this->actingAs($this->admin())->putJson(route('master.sasaran-indikator.update', $item), [
            'kelompok_indikator_id' => $kelompokBaru->id,
            'nama' => 'Dipakai IKU',
            'updated_at' => $item->updated_at->toJSON(),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.kelompok_indikator_id.0', 'Kelompok indikator tidak dapat diubah karena sasaran ini sudah dipakai oleh 1 IKU.');

        $this->assertNotSame($kelompokBaru->id, $item->fresh()->kelompok_indikator_id);
    }

    public function test_update_with_stale_updated_at_is_rejected_with_409(): void
    {
        $item = SasaranIndikator::factory()->create(['nama' => 'Nama Lama']);
        $dilihat = $item->updated_at->toJSON();

        $this->travel(5)->seconds();
        $item->update(['nama' => 'Diubah Orang Lain']);

        $this->actingAs($this->admin())->putJson(route('master.sasaran-indikator.update', $item), [
            'kelompok_indikator_id' => $item->kelompok_indikator_id,
            'nama' => 'Perubahan Saya',
            'updated_at' => $dilihat,
        ])->assertConflict()->assertJsonPath('success', false);

        $this->assertSame('Diubah Orang Lain', $item->fresh()->nama);
    }

    public function test_unused_item_is_soft_deleted_and_audited(): void
    {
        $item = SasaranIndikator::factory()->create();

        $this->actingAs($this->admin())->deleteJson(route('master.sasaran-indikator.destroy', $item))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSoftDeleted($item);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $item->id, 'aksi' => 'DELETE']);
    }

    public function test_item_in_use_cannot_be_deleted(): void
    {
        $item = SasaranIndikator::factory()->create(['nama' => 'Sedang Dipakai']);
        Iku::factory()->create(['sasaran_indikator_id' => $item->id]);

        $this->actingAs($this->admin())->deleteJson(route('master.sasaran-indikator.destroy', $item))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Sasaran indikator "Sedang Dipakai" masih dipakai oleh 1 IKU, jadi tidak dapat dihapus.');

        $this->assertNotSoftDeleted($item);
        $this->assertDatabaseMissing('audit_log', ['entitas_id' => $item->id, 'aksi' => 'DELETE']);
    }

    public function test_invalid_uuid_in_url_is_not_found(): void
    {
        $this->actingAs($this->admin())->deleteJson('/master/sasaran-indikator/bukan-uuid')->assertNotFound();
    }
}
