<?php

namespace Tests\Feature\Iki;

use App\Enums\AktorIki;
use App\Models\Iki;
use App\Models\SubIki;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IkiDaftarTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    public function test_guest_and_pegawai_are_rejected(): void
    {
        $iki = Iki::factory()->create(['aktor' => AktorIki::Dosen->value]);
        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);

        $this->get(route('iki.index'))->assertRedirect(route('login'));
        $this->actingAs($pegawai)->get(route('iki.index'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('iki.data'))->assertForbidden();
        $this->actingAs($pegawai)->deleteJson(route('iki.destroy', $iki))->assertForbidden();
    }

    public function test_admin_can_create_view_and_simulate_iki(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('iki.store'), [
            'aktor' => AktorIki::Dosen->value,
            'klaster' => 'Capaian SKP',
            'bobot' => '80',
            'punya_sub' => false,
            'kriteria' => 'Target SKP tahunan',
        ])->assertCreated();

        $iki = Iki::where('kode', 'IKI-1')->firstOrFail();

        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($admin)->getJson(route('iki.data'))->assertOk()->assertJsonCount(1, 'data');
        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()));

        $this->actingAs($admin)->postJson(route('iki.simulasi'), [
            'aktor' => AktorIki::Dosen->value,
            'klaster' => [$iki->id => 100],
        ])
            ->assertOk()
            ->assertJsonPath('data.skor_skp', 80)
            ->assertJsonPath('data.total_skor', 80);
    }

    public function test_iki_with_active_sub_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $iki = Iki::factory()->create(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-2', 'bobot' => '20']);
        SubIki::factory()->create(['iki_id' => $iki->id, 'aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-2A', 'bobot' => '10']);

        $this->actingAs($admin)->deleteJson(route('iki.destroy', $iki))
            ->assertUnprocessable();
        $this->assertNotSoftDeleted($iki);
    }
}
