<?php

namespace Tests\Feature\Remunerasi;

use App\Enums\AktorIki;
use App\Models\AuditLog;
use App\Models\JabatanRemunerasi;
use App\Models\RubrikRemunerasi;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JabatanRemunerasiTest extends TestCase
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

    public function test_guest_and_pegawai_cannot_access_master_routes(): void
    {
        $this->get(route('remunerasi.jabatan.index'))->assertRedirect(route('login'));
        $this->getJson(route('remunerasi.jabatan.data'))->assertUnauthorized();

        $pegawai = $this->pegawai();
        $this->actingAs($pegawai)->get(route('remunerasi.jabatan.index'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('remunerasi.jabatan.data'))->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('remunerasi.jabatan.store'), [])->assertForbidden();
    }

    public function test_admin_can_view_master_page_and_data(): void
    {
        JabatanRemunerasi::factory()->create([
            'aktor' => AktorIki::Dosen,
            'nama_jabatan' => 'Lektor',
        ]);

        $this->actingAs($this->admin())
            ->get(route('remunerasi.jabatan.index'))
            ->assertOk()
            ->assertViewIs('remunerasi.jabatan.index')
            ->assertSee('Tambah Jabatan');

        $this->actingAs($this->admin())
            ->getJson(route('remunerasi.jabatan.data'))
            ->assertOk()
            ->assertJsonPath('data.0.aktor', AktorIki::Dosen->value)
            ->assertJsonPath('data.0.nama_jabatan', 'Lektor')
            ->assertJsonPath('data.0.rubrik_count', 0);
    }

    public function test_admin_can_create_update_and_audit_jabatan(): void
    {
        $admin = $this->admin();

        $created = $this->actingAs($admin)
            ->postJson(route('remunerasi.jabatan.store'), [
                'aktor' => AktorIki::Dosen->value,
                'nama_jabatan' => '  Asisten Ahli  ',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $jabatan = JabatanRemunerasi::findOrFail($created->json('data.id'));
        $this->assertSame('Asisten Ahli', $jabatan->nama_jabatan);
        $this->assertSame($admin->id, AuditLog::where('entitas_id', $jabatan->id)->firstOrFail()->user_id);

        $this->actingAs($admin)
            ->putJson(route('remunerasi.jabatan.update', $jabatan), [
                'aktor' => AktorIki::Dosen->value,
                'nama_jabatan' => 'Asisten Ahli Senior',
                'updated_at' => $jabatan->updated_at->toJSON(),
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('Asisten Ahli Senior', $jabatan->fresh()->nama_jabatan);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $jabatan->id, 'aksi' => 'UPDATE']);
    }

    public function test_validation_rejects_invalid_and_duplicate_jabatan(): void
    {
        $existing = JabatanRemunerasi::factory()->create([
            'aktor' => AktorIki::Dosen,
            'nama_jabatan' => 'Lektor',
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('remunerasi.jabatan.store'), [
                'aktor' => 'pegawai',
                'nama_jabatan' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['aktor', 'nama_jabatan']]);

        $this->actingAs($admin)
            ->postJson(route('remunerasi.jabatan.store'), [
                'aktor' => AktorIki::Dosen->value,
                'nama_jabatan' => 'Lektor',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama_jabatan.0', 'Nama jabatan ini sudah ada pada kategori tersebut (termasuk data yang pernah dihapus).');

        $this->assertDatabaseHas('jabatan_remunerasi', ['id' => $existing->id]);
    }

    public function test_name_cannot_be_reused_after_jabatan_is_soft_deleted(): void
    {
        $jabatan = JabatanRemunerasi::factory()->create([
            'aktor' => AktorIki::Dosen,
            'nama_jabatan' => 'Lektor',
        ]);
        $jabatan->delete();

        $this->actingAs($this->admin())
            ->postJson(route('remunerasi.jabatan.store'), [
                'aktor' => AktorIki::Dosen->value,
                'nama_jabatan' => 'Lektor',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama_jabatan.0', 'Nama jabatan ini sudah ada pada kategori tersebut (termasuk data yang pernah dihapus).');
    }

    public function test_unique_constraint_includes_category_and_prevents_duplicates(): void
    {
        JabatanRemunerasi::factory()->create([
            'aktor' => AktorIki::Dosen,
            'nama_jabatan' => 'Koordinator',
        ]);

        JabatanRemunerasi::factory()->create([
            'aktor' => AktorIki::Tendik,
            'nama_jabatan' => 'Koordinator',
        ]);

        $this->expectException(QueryException::class);
        JabatanRemunerasi::factory()->create([
            'aktor' => AktorIki::Dosen,
            'nama_jabatan' => 'Koordinator',
        ]);
    }

    public function test_category_cannot_change_and_jabatan_cannot_be_deleted_when_rubrik_exists(): void
    {
        $jabatan = JabatanRemunerasi::factory()->create([
            'aktor' => AktorIki::Dosen,
            'nama_jabatan' => 'Lektor',
        ]);
        $rubrik = RubrikRemunerasi::factory()->create(['jabatan_remunerasi_id' => $jabatan->id]);
        $rubrik->delete();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('remunerasi.jabatan.data'))
            ->assertOk()
            ->assertJsonPath('data.0.rubrik_count', 1);

        $this->actingAs($admin)
            ->putJson(route('remunerasi.jabatan.update', $jabatan), [
                'aktor' => AktorIki::Tendik->value,
                'nama_jabatan' => 'Lektor',
                'updated_at' => $jabatan->updated_at->toJSON(),
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.aktor.0', 'Kategori jabatan tidak dapat diubah karena jabatan ini sudah dipakai pada rubrik remunerasi.');

        $this->actingAs($admin)
            ->deleteJson(route('remunerasi.jabatan.destroy', $jabatan))
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertSoftDeleted($rubrik);
        $this->assertNotSoftDeleted($jabatan);
    }

    public function test_stale_update_is_rejected_with_conflict(): void
    {
        $jabatan = JabatanRemunerasi::factory()->create();
        $updatedAt = $jabatan->updated_at->toJSON();
        $this->travel(5)->seconds();
        $jabatan->update(['nama_jabatan' => 'Nama baru oleh admin lain']);

        $this->actingAs($this->admin())
            ->putJson(route('remunerasi.jabatan.update', $jabatan), [
                'aktor' => $jabatan->aktor->value,
                'nama_jabatan' => 'Nama dari form lama',
                'updated_at' => $updatedAt,
            ])
            ->assertConflict()
            ->assertJsonPath('success', false);

        $this->assertSame('Nama baru oleh admin lain', $jabatan->fresh()->nama_jabatan);
    }

    public function test_unused_jabatan_is_soft_deleted_and_audited(): void
    {
        $jabatan = JabatanRemunerasi::factory()->create();

        $this->actingAs($this->admin())
            ->deleteJson(route('remunerasi.jabatan.destroy', $jabatan))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted($jabatan);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $jabatan->id, 'aksi' => 'DELETE']);
    }

    public function test_data_endpoint_query_count_does_not_grow_with_rows(): void
    {
        JabatanRemunerasi::factory()->count(30)->create();
        $admin = $this->admin();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('remunerasi.jabatan.data'))->assertOk();
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(5, $jumlahQuery);
    }

    public function test_invalid_uuid_in_route_is_not_found(): void
    {
        $this->actingAs($this->admin())
            ->deleteJson('/remunerasi/jabatan/bukan-uuid')
            ->assertNotFound();
    }
}
