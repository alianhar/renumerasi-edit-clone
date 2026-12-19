<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\TahunAnggaranAktif;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_shows_available_and_coming_soon_items_for_admin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('master.satuan.index'), false)
            ->assertSeeText('Satuan')
            ->assertSeeText('Unit Kerja')
            ->assertSeeText('Segera hadir');
    }

    public function test_pegawai_does_not_see_admin_menu(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_PEGAWAI]))->get(route('dashboard'))
            ->assertOk()
            ->assertDontSeeText('Data Master')
            ->assertDontSee(route('master.satuan.index'), false);
    }

    public function test_app_name_comes_from_config(): void
    {
        config(['app.name' => 'Nama Uji Coba']);

        $this->get(route('login'))->assertOk()->assertSeeText('Masuk ke Nama Uji Coba');
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertSee('Nama Uji Coba');
    }

    public function test_user_can_switch_tahun_anggaran(): void
    {
        $tahun2026 = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        $tahun2027 = TahunAnggaran::factory()->create(['tahun' => 2027]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertSee('2027');
        $this->assertSame($tahun2026->id, app(TahunAnggaranAktif::class)->terpilih()->id);

        $this->actingAs($user)->from(route('dashboard'))
            ->post(route('tahun-anggaran.pilih'), ['tahun_anggaran_id' => $tahun2027->id])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Tahun anggaran 2027 ditampilkan.');

        $this->assertSame($tahun2027->id, app(TahunAnggaranAktif::class)->terpilih()->id);
    }

    public function test_switching_to_unknown_tahun_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())->from(route('dashboard'))
            ->post(route('tahun-anggaran.pilih'), ['tahun_anggaran_id' => '0198f1d2-0000-7000-8000-000000000000'])
            ->assertSessionHasErrors('tahun_anggaran_id');
    }

    public function test_login_success_failure_and_logout_are_audited(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $this->post('/login', ['login' => 'superadmin', 'password' => 'salah']);
        $this->post('/login', ['login' => 'superadmin', 'password' => 'password']);
        $this->post('/logout');

        $this->assertSame(['LOGIN_GAGAL', 'LOGIN', 'LOGOUT'], AuditLog::orderBy('created_at')->orderBy('id')->pluck('aksi')->all());
        $gagal = AuditLog::where('aksi', 'LOGIN_GAGAL')->first();
        $this->assertSame(User::where('username', 'superadmin')->value('id'), $gagal->user_id);
        // Isian login disamarkan: pengguna kadang mengetik kata sandi di kolom username.
        $this->assertSame(['login' => 'sup*******'], $gagal->payload_diff['sesudah']);
    }

    public function test_failed_login_for_unknown_account_is_masked_and_has_no_user(): void
    {
        $this->post('/login', ['login' => 'KataSandiRahasia123', 'password' => 'apa saja']);

        $gagal = AuditLog::where('aksi', 'LOGIN_GAGAL')->firstOrFail();
        $this->assertNull($gagal->user_id);
        $this->assertSame('Kat****************', $gagal->payload_diff['sesudah']['login']);
        $this->assertStringNotContainsString('KataSandiRahasia123', json_encode($gagal->payload_diff));
    }

    public function test_login_throttle_is_per_account_not_per_ip(): void
    {
        $this->seed(SuperAdminSeeder::class);

        foreach (['10.0.0.1', '10.0.0.2', '10.0.0.3', '10.0.0.4', '10.0.0.5'] as $ip) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/login', ['login' => 'superadmin', 'password' => 'salah']);
        }

        // Percobaan ke-6 dari IP lain tetap ditolak karena kuncinya username.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->from('/')
            ->post('/login', ['login' => 'superadmin', 'password' => 'password'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_security_headers_are_present(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_layout_reads_tahun_anggaran_cache_at_most_once_per_request(): void
    {
        config(['cache.default' => 'database']);
        Cache::flush();
        TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        // Panaskan cache tahun anggaran.
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();

        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();

        $queries = DB::getQueryLog();
        $cacheQueries = array_filter($queries, fn (array $q) => str_contains($q['query'], '"cache"') || str_contains($q['query'], '`cache`'));
        $tahunQueries = array_filter($queries, fn (array $q) => str_contains($q['query'], 'tahun_anggaran'));

        $this->assertLessThanOrEqual(1, count($cacheQueries), 'cache tahun anggaran hanya boleh dibaca paling banyak sekali per request');
        $this->assertCount(0, $tahunQueries, 'tabel tahun_anggaran tidak boleh di-query ulang saat cache hangat');
        $this->assertLessThanOrEqual(15, count($queries));
    }
}
