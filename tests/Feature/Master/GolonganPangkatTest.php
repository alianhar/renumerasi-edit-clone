<?php

namespace Tests\Feature\Master;

use App\Models\AuditLog;
use App\Models\GolonganPangkat;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GolonganPangkatTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_pegawai_cannot_manage_golongan_pangkat(): void
    {
        $this->get(route('master.golongan-pangkat.index'))->assertRedirect(route('login'));
        $this->getJson(route('master.golongan-pangkat.data'))->assertUnauthorized();

        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $this->actingAs($pegawai)->get(route('master.golongan-pangkat.index'))->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('master.golongan-pangkat.store'), [])->assertForbidden();
    }

    public function test_admin_can_create_update_and_soft_delete_golongan(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $created = $this->actingAs($admin)
            ->postJson(route('master.golongan-pangkat.store'), ['kode_golongan' => 'III/a'])
            ->assertCreated();

        $item = GolonganPangkat::findOrFail($created->json('data.id'));
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $item->id, 'aksi' => 'CREATE']);

        $this->actingAs($admin)
            ->putJson(route('master.golongan-pangkat.update', $item), [
                'kode_golongan' => 'III/b',
                'updated_at' => $item->updated_at->toJSON(),
            ])
            ->assertOk();

        $this->assertSame('III/b', $item->fresh()->kode_golongan);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $item->id, 'aksi' => 'UPDATE']);

        $this->actingAs($admin)
            ->deleteJson(route('master.golongan-pangkat.destroy', $item))
            ->assertOk();
        $this->assertSoftDeleted($item);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $item->id, 'aksi' => 'DELETE']);
    }

    public function test_duplicate_code_is_rejected_by_validation_and_unique_constraint(): void
    {
        $item = GolonganPangkat::factory()->create(['kode_golongan' => 'III/a']);
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($admin)
            ->postJson(route('master.golongan-pangkat.store'), ['kode_golongan' => 'III/a'])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['kode_golongan']]);

        $this->expectException(QueryException::class);
        GolonganPangkat::factory()->create(['kode_golongan' => $item->kode_golongan]);
    }
}
