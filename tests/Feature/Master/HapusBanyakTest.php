<?php

namespace Tests\Feature\Master;

use App\Models\AuditLog;
use App\Models\Iku;
use App\Models\Jabatan;
use App\Models\KelompokIndikator;
use App\Models\SasaranIndikator;
use App\Models\Satuan;
use App\Models\SumberSistem;
use App\Models\TahunAnggaran;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Hapus banyak (soft delete) untuk semua tabel Data Master.
 */
class HapusBanyakTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: array<int, Model>}>
     */
    private function entitas(): array
    {
        return [
            ['master.tahun-anggaran.hapus-banyak', 'tahun anggaran', [
                TahunAnggaran::factory()->create(['tahun' => 2027, 'aktif' => false]),
                TahunAnggaran::factory()->create(['tahun' => 2028, 'aktif' => false]),
            ]],
            ['master.unit-kerja.hapus-banyak', 'unit kerja', UnitKerja::factory()->count(2)->create()->all()],
            ['master.jabatan.hapus-banyak', 'jabatan', Jabatan::factory()->count(2)->create()->all()],
            ['master.satuan.hapus-banyak', 'satuan', Satuan::factory()->count(2)->create()->all()],
            ['master.sumber-sistem.hapus-banyak', 'sumber sistem', SumberSistem::factory()->count(2)->create()->all()],
            ['master.kelompok-indikator.hapus-banyak', 'kelompok indikator', KelompokIndikator::factory()->count(2)->create()->all()],
            ['master.sasaran-indikator.hapus-banyak', 'sasaran indikator', SasaranIndikator::factory()->count(2)->create()->all()],
        ];
    }

    public function test_guest_and_pegawai_are_rejected_on_all_bulk_routes(): void
    {
        $entitas = $this->entitas();

        foreach ($entitas as [$route, $label, $items]) {
            $this->deleteJson(route($route), ['ids' => [$items[0]->id]])->assertUnauthorized();
        }

        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        foreach ($entitas as [$route, $label, $items]) {
            $this->actingAs($pegawai)->deleteJson(route($route), ['ids' => [$items[0]->id]])->assertForbidden();
            $this->assertNotSoftDeleted($items[0]);
        }
    }

    public function test_admin_bulk_deletes_selected_rows_as_soft_delete_and_audits_each(): void
    {
        foreach ($this->entitas() as [$route, $label, $items]) {
            $admin = $this->admin();
            $dihapus = $items[0];
            $tersisa = $items[1];

            $this->actingAs($admin)->deleteJson(route($route), ['ids' => [$dihapus->id]])
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.jumlah', 1)
                ->assertJsonPath('message', "1 {$label} berhasil dihapus.");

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
    }

    public function test_bulk_delete_is_atomic_when_one_selected_row_is_still_in_use(): void
    {
        $dipakai = Satuan::factory()->create(['nama_satuan' => 'Persen (%)']);
        $bebas = Satuan::factory()->create(['nama_satuan' => 'Orang']);
        Iku::factory()->create(['satuan_id' => $dipakai->id]);

        $this->actingAs($this->admin())->deleteJson(route('master.satuan.hapus-banyak'), [
            'ids' => [$dipakai->id, $bebas->id],
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Satuan "Persen (%)" masih dipakai oleh 1 IKU, jadi tidak dapat dihapus.');

        $this->assertNotSoftDeleted($dipakai);
        $this->assertNotSoftDeleted($bebas);
        $this->assertSame(0, AuditLog::where('aksi', 'DELETE')->count());
    }

    public function test_bulk_delete_rejects_empty_or_unknown_ids_per_item(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->deleteJson(route('master.satuan.hapus-banyak'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.ids.0', 'Pilih minimal satu data yang akan dihapus.');

        $this->actingAs($admin)->deleteJson(route('master.satuan.hapus-banyak'), ['ids' => ['bukan-uuid']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ids.0');

        $this->actingAs($admin)->deleteJson(route('master.satuan.hapus-banyak'), ['ids' => [Str::uuid7()->toString()]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ids');
    }
}
