<?php

namespace Tests\Feature\Kepegawaian;

use App\Models\Unor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    private function buatUnor(string $kode, int $level, ?string $parentId = null): Unor
    {
        return Unor::query()->create([
            'kode' => $kode,
            'nama' => 'UNOR '.$kode,
            'jenis_unor' => 'Unit Kerja',
            'level' => $level,
            'parent_id' => $parentId,
        ]);
    }

    public function test_guest_and_pegawai_cannot_manage_unor(): void
    {
        $this->get(route('kepegawaian.unor.index'))->assertRedirect(route('login'));
        $this->getJson(route('kepegawaian.unor.data'))->assertUnauthorized();

        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $this->actingAs($pegawai)->get(route('kepegawaian.unor.index'))->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('kepegawaian.unor.store'), [])->assertForbidden();
    }

    public function test_parent_options_expose_level_and_master_page_is_rendered(): void
    {
        $this->buatUnor('1.01', 1);
        $this->buatUnor('1.01.01', 2);

        $this->actingAs($this->admin())
            ->get(route('kepegawaian.unor.index'))
            ->assertOk()
            ->assertViewIs('kepegawaian.unor.index')
            ->assertSee('data-level="1"', false)
            ->assertSee('data-level="2"', false)
            ->assertSee('Tambah UNOR');
    }

    public function test_parent_must_be_exactly_one_level_above(): void
    {
        $admin = $this->admin();
        $level1 = $this->buatUnor('1.01', 1);
        $level2 = $this->buatUnor('1.01.01', 2, $level1->id);
        $level3 = $this->buatUnor('1.01.01.01', 3, $level2->id);

        $this->actingAs($admin)
            ->postJson(route('kepegawaian.unor.store'), [
                'kode' => '1.01.01.01.01',
                'nama' => 'Unit Level 4',
                'jenis_unor' => 'Unit Kerja',
                'level' => 4,
                'parent_id' => $level3->id,
            ])
            ->assertCreated();

        $this->actingAs($admin)
            ->postJson(route('kepegawaian.unor.store'), [
                'kode' => '1.01.01.02',
                'nama' => 'Unit Level 3 Salah Induk',
                'jenis_unor' => 'Unit Kerja',
                'level' => 3,
                'parent_id' => $level1->id,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.parent_id.0', 'UNOR induk harus memiliki level 2.');

        $this->actingAs($admin)
            ->postJson(route('kepegawaian.unor.store'), [
                'kode' => '1.01.02',
                'nama' => 'Unit Level 1 Dengan Induk',
                'jenis_unor' => 'Unit Kerja',
                'level' => 1,
                'parent_id' => $level1->id,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.parent_id.0', 'UNOR level 1 adalah akar dan tidak boleh memiliki UNOR induk.');
    }
}
