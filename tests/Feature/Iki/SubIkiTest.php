<?php

namespace Tests\Feature\Iki;

use App\Enums\AktorIki;
use App\Models\Iki;
use App\Models\SubIki;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubIkiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    public function test_sub_iki_respects_parent_quota_and_ownership(): void
    {
        $admin = $this->admin();
        $iki = Iki::factory()->create(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-2', 'bobot' => '20']);
        $ikiLain = Iki::factory()->create(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-3', 'bobot' => '20']);

        $this->actingAs($admin)->postJson(route('iki.sub.store', $iki), [
            'klaster' => 'Komponen A',
            'kriteria' => 'Kriteria A',
            'bobot' => '15',
        ])->assertCreated();

        // Melebihi plafon 20% (15 + 10 = 25 > 20) -> 422.
        $this->actingAs($admin)->postJson(route('iki.sub.store', $iki), [
            'klaster' => 'Komponen B',
            'kriteria' => 'Kriteria B',
            'bobot' => '10',
        ])->assertUnprocessable()->assertJsonValidationErrors('bobot');

        // Kode Sub IKI otomatis dari prefix induk + suffix huruf (IKI-2A).
        $sub = SubIki::where('kode', 'IKI-2A')->firstOrFail();
        $this->actingAs($admin)->deleteJson(route('iki.sub.destroy', ['iki' => $ikiLain, 'subIki' => $sub]))
            ->assertNotFound();
    }
}
