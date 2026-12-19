<?php

namespace Tests\Feature\Iki;

use App\Models\Iki;
use App\Models\SifatKomponen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SifatKomponenTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    public function test_guest_and_pegawai_are_rejected(): void
    {
        $item = SifatKomponen::factory()->create();
        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);

        $this->get(route('iki.sifat-komponen.index'))->assertRedirect(route('login'));
        $this->actingAs($pegawai)->get(route('iki.sifat-komponen.index'))->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('iki.sifat-komponen.store'), ['nama_komponen' => 'Wajib'])->assertForbidden();
        $this->actingAs($pegawai)->deleteJson(route('iki.sifat-komponen.destroy', $item))->assertForbidden();
    }

    public function test_admin_crud_and_delete_protection(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iki.sifat-komponen.store'), ['nama_komponen' => 'Wajib Uji'])
            ->assertCreated();

        $item = SifatKomponen::where('nama_komponen', 'Wajib Uji')->firstOrFail();

        $this->actingAs($admin)->putJson(route('iki.sifat-komponen.update', $item), [
            'nama_komponen' => 'Wajib Uji Baru',
            'updated_at' => $item->updated_at->toJSON(),
        ])->assertOk();

        Iki::factory()->create(['sifat_komponen_id' => $item->id]);
        $this->actingAs($admin)->deleteJson(route('iki.sifat-komponen.destroy', $item))
            ->assertUnprocessable();
    }
}
