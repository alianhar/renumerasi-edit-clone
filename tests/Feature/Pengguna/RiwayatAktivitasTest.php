<?php

namespace Tests\Feature\Pengguna;

use App\Enums\AksiAudit;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RiwayatAktivitasTest extends TestCase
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

    public function test_guest_and_pegawai_are_rejected(): void
    {
        $log = AuditLog::create([
            'user_id' => $this->admin()->id,
            'aksi' => AksiAudit::Login->value,
            'entitas_tabel' => 'users',
        ]);

        $this->get(route('pengguna.aktivitas.index'))->assertRedirect(route('login'));
        $this->getJson(route('pengguna.aktivitas.data'))->assertUnauthorized();
        $this->getJson(route('pengguna.aktivitas.show', $log))->assertUnauthorized();

        $pegawai = $this->pegawai();
        $this->actingAs($pegawai)->get(route('pengguna.aktivitas.index'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('pengguna.aktivitas.data'))->assertForbidden();
        $this->actingAs($pegawai)->getJson(route('pengguna.aktivitas.show', $log))->assertForbidden();
    }

    public function test_data_endpoint_omits_payload_diff_and_respects_date_and_query_budget(): void
    {
        $admin = $this->admin();
        AuditLog::create([
            'user_id' => $admin->id,
            'aksi' => AksiAudit::Create->value,
            'entitas_tabel' => 'satuan',
            'payload_diff' => ['sebelum' => [], 'sesudah' => ['nama_satuan' => 'Persen']],
        ]);
        AuditLog::create([
            'user_id' => $admin->id,
            'aksi' => AksiAudit::Logout->value,
            'entitas_tabel' => 'users',
            'payload_diff' => null,
        ]);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $respons = $this->actingAs($admin)->getJson(route('pengguna.aktivitas.data', [
            'dari' => now()->subDays(7)->toDateString(),
            'sampai' => now()->toDateString(),
            'aksi' => AksiAudit::Create->value,
        ]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ada_detail', true)
            ->assertJsonPath('data.0.peran', 'Super Admin')
            ->assertJsonMissingPath('data.0.payload_diff');

        $this->assertLessThanOrEqual(4, count(DB::getQueryLog()));

        $id = $respons->json('data.0.id');
        $this->actingAs($admin)->getJson(route('pengguna.aktivitas.show', $id))
            ->assertOk()
            ->assertJsonPath('data.perubahan.0.sesudah', 'Persen');
    }

    public function test_date_range_exceeding_90_days_is_rejected(): void
    {
        $this->actingAs($this->admin())->getJson(route('pengguna.aktivitas.data', [
            'dari' => now()->subDays(120)->toDateString(),
            'sampai' => now()->toDateString(),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sampai');
    }
}
