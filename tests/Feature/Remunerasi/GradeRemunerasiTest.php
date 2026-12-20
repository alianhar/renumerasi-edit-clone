<?php

namespace Tests\Feature\Remunerasi;

use App\Models\AuditLog;
use App\Models\GradeRemunerasi;
use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class GradeRemunerasiTest extends TestCase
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
        $this->get(route('remunerasi.grade.index'))->assertRedirect(route('login'));
        $this->getJson(route('remunerasi.grade.data'))->assertUnauthorized();

        $pegawai = $this->pegawai();
        $this->actingAs($pegawai)->get(route('remunerasi.grade.index'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('remunerasi.grade.data'))->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('remunerasi.grade.store'), [])->assertForbidden();
    }

    public function test_admin_can_view_grade_list(): void
    {
        GradeRemunerasi::factory()->create([
            'nama' => 'Grade 13',
        ]);

        $this->actingAs($this->admin())
            ->get(route('remunerasi.grade.index'))
            ->assertOk()
            ->assertViewIs('remunerasi.grade.index')
            ->assertSee('Tambah Grade')
            ->assertSee('data-url-hapus-banyak', false);

        $this->actingAs($this->admin())
            ->getJson(route('remunerasi.grade.data'))
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Grade 13')
            ->assertJsonPath('data.0.jabatan_count', 0);
    }

    public function test_admin_can_create_update_and_audit_grade(): void
    {
        $admin = $this->admin();

        $created = $this->actingAs($admin)
            ->postJson(route('remunerasi.grade.store'), [
                'nama' => ' Grade 13 ',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $grade = GradeRemunerasi::findOrFail($created->json('data.id'));
        $this->assertSame('Grade 13', $grade->nama);
        $this->assertSame($admin->id, AuditLog::where('entitas_id', $grade->id)->firstOrFail()->user_id);

        $this->actingAs($admin)
            ->putJson(route('remunerasi.grade.update', $grade), [
                'nama' => 'Grade 13 baru',
                'updated_at' => $grade->updated_at->toJSON(),
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('Grade 13 baru', $grade->fresh()->nama);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $grade->id, 'aksi' => 'UPDATE']);
    }

    public function test_validation_rejects_invalid_and_duplicate_grade(): void
    {
        $grade = GradeRemunerasi::factory()->create([
            'nama' => 'Grade 13',
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('remunerasi.grade.store'), [
                'nama' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['nama']]);

        $this->actingAs($admin)
            ->postJson(route('remunerasi.grade.store'), [
                'nama' => $grade->nama,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama.0', 'Nama grade ini sudah ada.');
    }

    public function test_grade_name_cannot_be_reused_after_soft_delete(): void
    {
        $grade = GradeRemunerasi::factory()->create([
            'nama' => 'Grade 13',
        ]);
        $grade->delete();

        $this->actingAs($this->admin())
            ->postJson(route('remunerasi.grade.store'), [
                'nama' => 'Grade 13',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama.0', 'Nama grade ini sudah ada.');
    }

    public function test_unique_constraint_prevents_duplicate_grade_names(): void
    {
        GradeRemunerasi::factory()->create([
            'nama' => 'Grade 13',
        ]);

        $this->expectException(QueryException::class);
        GradeRemunerasi::factory()->create([
            'nama' => 'Grade 13',
        ]);
    }

    public function test_grade_cannot_be_changed_or_deleted_when_used_by_jabatan(): void
    {
        $grade = GradeRemunerasi::factory()->create([
            'nama' => 'Grade 13',
        ]);
        Jabatan::factory()->create(['grade_remunerasi_id' => $grade->id]);

        $this->actingAs($this->admin())
            ->getJson(route('remunerasi.grade.data'))
            ->assertOk()
            ->assertJsonPath('data.0.jabatan_count', 1);

        $this->actingAs($this->admin())
            ->putJson(route('remunerasi.grade.update', $grade), [
                'nama' => 'Grade Baru',
                'updated_at' => $grade->updated_at->toJSON(),
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.grade.0', 'Grade ini sudah dipakai oleh jabatan, jadi namanya tidak dapat diubah.');

        $this->actingAs($this->admin())
            ->deleteJson(route('remunerasi.grade.destroy', $grade))
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertNotSoftDeleted($grade);
    }

    public function test_stale_update_is_rejected_with_conflict(): void
    {
        $grade = GradeRemunerasi::factory()->create();
        $updatedAt = $grade->updated_at->toJSON();
        $this->travel(5)->seconds();
        $grade->update(['nama' => 'Grade baru oleh admin lain']);

        $this->actingAs($this->admin())
            ->putJson(route('remunerasi.grade.update', $grade), [
                'nama' => 'Grade dari form lama',
                'updated_at' => $updatedAt,
            ])
            ->assertConflict()
            ->assertJsonPath('success', false);

        $this->assertSame('Grade baru oleh admin lain', $grade->fresh()->nama);
    }

    public function test_unused_grade_is_soft_deleted_and_audited(): void
    {
        $grade = GradeRemunerasi::factory()->create();

        $this->actingAs($this->admin())
            ->deleteJson(route('remunerasi.grade.destroy', $grade))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted($grade);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $grade->id, 'aksi' => 'DELETE']);
    }

    public function test_bulk_delete_requires_admin_and_validates_ids(): void
    {
        $grade = GradeRemunerasi::factory()->create();

        $this->deleteJson(route('remunerasi.grade.hapus-banyak'), ['ids' => [$grade->id]])
            ->assertUnauthorized();

        $pegawai = $this->pegawai();
        $this->actingAs($pegawai)
            ->deleteJson(route('remunerasi.grade.hapus-banyak'), ['ids' => [$grade->id]])
            ->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)
            ->deleteJson(route('remunerasi.grade.hapus-banyak'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.ids.0', 'Pilih minimal satu data yang akan dihapus.');

        $this->actingAs($admin)
            ->deleteJson(route('remunerasi.grade.hapus-banyak'), ['ids' => ['bukan-uuid']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ids.0');

        $this->actingAs($admin)
            ->deleteJson(route('remunerasi.grade.hapus-banyak'), ['ids' => [Str::uuid7()->toString()]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ids');

        $this->assertNotSoftDeleted($grade);
    }

    public function test_admin_can_bulk_delete_unused_grades_and_audit_each(): void
    {
        $admin = $this->admin();
        $dihapus = GradeRemunerasi::factory()->create();
        $tersisa = GradeRemunerasi::factory()->create();

        $this->actingAs($admin)
            ->deleteJson(route('remunerasi.grade.hapus-banyak'), ['ids' => [$dihapus->id]])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jumlah', 1)
            ->assertJsonPath('message', '1 grade berhasil dihapus.');

        $this->assertSoftDeleted($dihapus);
        $this->assertNotSoftDeleted($tersisa);
        $this->assertDatabaseHas('audit_log', [
            'entitas_id' => $dihapus->id,
            'aksi' => 'DELETE',
            'user_id' => $admin->id,
        ]);
        $this->assertDatabaseMissing('audit_log', [
            'entitas_id' => $tersisa->id,
            'aksi' => 'DELETE',
        ]);
    }

    public function test_bulk_delete_is_atomic_when_one_grade_is_used_by_jabatan(): void
    {
        $dipakai = GradeRemunerasi::factory()->create(['nama' => 'Grade 13']);
        $bebas = GradeRemunerasi::factory()->create(['nama' => 'Grade 14']);
        Jabatan::factory()->create(['grade_remunerasi_id' => $dipakai->id]);

        $this->actingAs($this->admin())
            ->deleteJson(route('remunerasi.grade.hapus-banyak'), ['ids' => [$dipakai->id, $bebas->id]])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Grade "Grade 13" masih dipakai oleh 1 jabatan, jadi tidak dapat dihapus.');

        $this->assertNotSoftDeleted($dipakai);
        $this->assertNotSoftDeleted($bebas);
        $this->assertSame(0, AuditLog::where('aksi', 'DELETE')->count());
    }

    public function test_data_endpoint_query_count_does_not_grow_with_rows(): void
    {
        GradeRemunerasi::factory()->count(10)->create();
        $admin = $this->admin();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('remunerasi.grade.data'))->assertOk();
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(5, $jumlahQuery);
    }

    public function test_invalid_uuid_in_route_is_not_found(): void
    {
        $this->actingAs($this->admin())
            ->deleteJson('/remunerasi/grade/bukan-uuid')
            ->assertNotFound();
    }
}
