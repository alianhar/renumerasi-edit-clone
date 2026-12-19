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

    public function test_tendik_klaster_rejects_sub_iki_management(): void
    {
        $admin = $this->admin();
        $tendik = Iki::factory()->create(['aktor' => AktorIki::Tendik->value, 'kode' => 'IKI-2', 'bobot' => '30']);

        $this->actingAs($admin)->get(route('iki.sub.index', $tendik))->assertNotFound();
        $this->actingAs($admin)->getJson(route('iki.sub.data', $tendik))->assertNotFound();

        $this->actingAs($admin)->postJson(route('iki.sub.store', $tendik), [
            'klaster' => 'Sub Tendik',
            'kriteria' => 'Kriteria',
            'bobot' => '15',
        ])->assertUnprocessable()->assertJsonValidationErrors('parent_iki_id');

        $subLegacy = SubIki::factory()->create([
            'iki_id' => $tendik->id,
            'aktor' => AktorIki::Tendik->value,
            'kode' => 'IKI-2A',
            'bobot' => '15',
        ]);

        $this->actingAs($admin)->putJson(route('iki.sub.update', ['iki' => $tendik, 'subIki' => $subLegacy]), [
            'klaster' => 'Ubah Sub Tendik',
            'kriteria' => 'Kriteria',
            'bobot' => '15',
            'updated_at' => $subLegacy->updated_at->toJSON(),
        ])->assertUnprocessable()->assertJsonValidationErrors('parent_iki_id');
    }

    public function test_sub_iki_falls_back_skor_pengukuran_from_max_without_overwriting_explicit_skor(): void
    {
        $admin = $this->admin();
        $dosen = Iki::factory()->create(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-3', 'bobot' => '20']);

        $this->actingAs($admin)->postJson(route('iki.sub.store', $dosen), [
            'klaster' => 'Publikasi Bereputasi',
            'kriteria' => 'Publikasi ilmiah',
            'bobot' => '15',
            'label_pengukuran_1' => 'Tier 1',
            'nilai_pengukuran_1_min' => '10',
            'nilai_pengukuran_1_max' => '15',
            'skor_pengukuran_1' => null,
            'label_pengukuran_2' => 'Tier 2',
            'nilai_pengukuran_2_min' => '5',
            'nilai_pengukuran_2_max' => '12',
            'skor_pengukuran_2' => '10',
        ])->assertCreated();

        $sub = SubIki::where('iki_id', $dosen->id)->firstOrFail();
        $this->assertSame('15.00', $sub->skor_pengukuran_1);
        $this->assertSame('10.00', $sub->skor_pengukuran_2);
        $this->assertSame('Tier 1', $sub->deskripsi_pengukuran_1);
    }

    public function test_sub_iki_form_exposes_and_saves_tier_descriptions(): void
    {
        $admin = $this->admin();
        $dosen = Iki::factory()->create(['aktor' => AktorIki::Dosen->value, 'kode' => 'IKI-3', 'bobot' => '20']);

        $this->actingAs($admin)->get(route('iki.sub.index', $dosen))
            ->assertOk()
            ->assertSee('name="deskripsi_pengukuran_1"', false)
            ->assertSee('name="deskripsi_pengukuran_3"', false);

        $this->actingAs($admin)->postJson(route('iki.sub.store', $dosen), [
            'klaster' => 'Publikasi Bereputasi',
            'kriteria' => 'Publikasi ilmiah',
            'bobot' => '15',
            'label_pengukuran_1' => 'T-0',
            'deskripsi_pengukuran_1' => 'Publikasi pada tahun berjalan.',
            'nilai_pengukuran_1_min' => '0',
            'nilai_pengukuran_1_max' => '0',
            'skor_pengukuran_1' => '15',
        ])->assertCreated();

        $sub = SubIki::where('iki_id', $dosen->id)->firstOrFail();
        $this->assertSame('Publikasi pada tahun berjalan.', $sub->deskripsi_pengukuran_1);
    }
}
