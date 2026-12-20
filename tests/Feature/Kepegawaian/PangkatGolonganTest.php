<?php

namespace Tests\Feature\Kepegawaian;

use App\Models\JenisKepegawaian;
use App\Models\KategoriPegawai;
use App\Models\PangkatGolongan;
use App\Models\ProfilePegawai;
use App\Models\Unor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PangkatGolonganTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    public function test_guest_and_pegawai_cannot_manage_pangkat_golongan(): void
    {
        $pangkat = PangkatGolongan::factory()->create();

        $this->get(route('kepegawaian.pangkat.index'))->assertRedirect(route('login'));
        $this->getJson(route('kepegawaian.pangkat.data'))->assertUnauthorized();

        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $this->actingAs($pegawai)->get(route('kepegawaian.pangkat.index'))->assertForbidden();
        $this->actingAs($pegawai)->postJson(route('kepegawaian.pangkat.store'), [])->assertForbidden();
        $this->actingAs($pegawai)->putJson(route('kepegawaian.pangkat.update', $pangkat), [])->assertForbidden();
        $this->actingAs($pegawai)->deleteJson(route('kepegawaian.pangkat.destroy', $pangkat))->assertForbidden();
    }

    public function test_admin_can_create_update_and_soft_delete_pangkat(): void
    {
        $admin = $this->admin();
        $created = $this->actingAs($admin)
            ->postJson(route('kepegawaian.pangkat.store'), [
                'kode' => 'III/a',
                'nama_pangkat' => 'Penata Muda',
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Pangkat "Penata Muda (III/a)" berhasil ditambahkan.');

        $item = PangkatGolongan::findOrFail($created->json('data.id'));
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $item->id, 'aksi' => 'CREATE']);

        $this->actingAs($admin)
            ->putJson(route('kepegawaian.pangkat.update', $item), [
                'kode' => 'III/b',
                'nama_pangkat' => 'Penata Muda Tingkat I',
                'updated_at' => $item->updated_at->toJSON(),
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Perubahan "Penata Muda Tingkat I (III/b)" berhasil disimpan.');

        $this->assertSame('III/b', $item->fresh()->kode);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $item->id, 'aksi' => 'UPDATE']);

        $this->actingAs($admin)
            ->deleteJson(route('kepegawaian.pangkat.destroy', $item))
            ->assertOk();

        $this->assertSoftDeleted($item);
        $this->assertDatabaseHas('audit_log', ['entitas_id' => $item->id, 'aksi' => 'DELETE']);
    }

    public function test_duplicate_kode_is_rejected(): void
    {
        PangkatGolongan::factory()->create(['kode' => 'III/a']);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('kepegawaian.pangkat.store'), [
                'kode' => 'III/a',
                'nama_pangkat' => 'Penata Muda',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('kode');
    }

    public function test_master_pegawai_uses_unified_pangkat_golongan_relation(): void
    {
        $admin = $this->admin();
        $pangkat = PangkatGolongan::factory()->create([
            'kode' => 'III/a',
            'nama_pangkat' => 'Penata Muda',
        ]);
        $unor = Unor::query()->create([
            'kode' => 'U.01',
            'nama' => 'Unit Uji',
            'jenis_unor' => 'Unit Kerja',
            'level' => 4,
        ]);
        $jenis = JenisKepegawaian::query()->create(['nama' => 'PNS']);
        $kategori = KategoriPegawai::query()->create(['nama' => 'Tendik']);
        $pegawai = ProfilePegawai::query()->create([
            'unor_id' => $unor->id,
            'pangkat_golongan_id' => $pangkat->id,
            'jenis_kepegawaian_id' => $jenis->id,
            'kategori_pegawai_id' => $kategori->id,
            'nip' => '199001012020011001',
            'nama' => 'Pegawai Uji',
            'instansi' => 'Kementerian Agama',
        ]);

        $this->actingAs($admin)
            ->get(route('kepegawaian.pegawai.index'))
            ->assertOk()
            ->assertSee('III/a — Penata Muda');

        $this->actingAs($admin)
            ->getJson(route('kepegawaian.pegawai.data'))
            ->assertOk()
            ->assertJsonPath('data.0.pangkat_label', 'Penata Muda (III/a)');

        $this->actingAs($admin)
            ->getJson(route('kepegawaian.pegawai.show', $pegawai))
            ->assertOk()
            ->assertJsonPath('data.pangkat', 'Penata Muda (III/a)');

        $this->actingAs($admin)
            ->deleteJson(route('kepegawaian.pangkat.destroy', $pangkat))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Pangkat/golongan ini masih dipakai oleh 1 data pegawai/riwayat.');

        $this->assertNotSoftDeleted($pangkat);
    }
}
