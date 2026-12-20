<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Iku;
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

    public function test_menu_shows_available_items_for_admin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('master.satuan.index'), false)
            ->assertSeeText('Satuan')
            ->assertSeeText('Unit Kerja');
    }

    public function test_header_has_profile_menu_search_and_utility_features(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-search', false)
            ->assertSee('data-profile-toggle', false)
            ->assertSeeText('Panel Shortcut')
            ->assertSeeText('Layar Penuh')
            ->assertSeeText('Mode Gelap')
            ->assertSeeText('Pengaturan')
            ->assertDontSee('label-tahun', false);
    }

    public function test_general_search_returns_matching_menu_and_iku(): void
    {
        $tahun = TahunAnggaran::factory()->create(['tahun' => 2026, 'aktif' => true]);
        Iku::factory()->create([
            'tahun_anggaran_id' => $tahun->id,
            'kode_iku' => 'IKU.CARI.01',
            'indikator_sasaran_program' => 'Indikator pencarian khusus',
        ]);
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->getJson(route('pencarian.index', ['q' => 'Satuan']))->assertUnauthorized();

        $this->actingAs($admin)->getJson(route('pencarian.index', ['q' => 'Satuan']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['jenis' => 'Menu', 'judul' => 'Satuan']);

        $cariIku = $this->actingAs($admin)->getJson(route('pencarian.index', ['q' => 'IKU.CARI']))
            ->assertOk()
            ->assertJsonFragment(['jenis' => 'IKU', 'judul' => 'IKU.CARI.01']);
        $this->assertNotContains('Pengaturan Umum', collect($cariIku->json('data'))->pluck('judul')->all());

        $this->actingAs($admin)->getJson(route('pencarian.index', ['q' => 'a']))
            ->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_pegawai_does_not_see_admin_menu(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_PEGAWAI]))->get(route('dashboard'))
            ->assertOk()
            ->assertDontSeeText('Data Master')
            ->assertDontSee(route('master.satuan.index'), false);
    }

    public function test_kepegawaian_submenus_are_moved_into_data_master(): void
    {
        $menu = collect(config('menu'));

        $this->assertNull($menu->firstWhere('label', 'Kepegawaian'), 'Grup Kepegawaian sudah tidak ada di sidebar');

        $master = $menu->firstWhere('label', 'Data Master');
        $this->assertNotNull($master);
        $ruteMaster = collect($master['items'])->pluck('route')->all();

        foreach ([
            'kepegawaian.pangkat.index',
            'kepegawaian.jenis.index',
            'kepegawaian.kategori.index',
            'kepegawaian.unor.index',
            'kepegawaian.pegawai.index',
        ] as $rute) {
            $this->assertContains($rute, $ruteMaster);
        }

        $this->assertNotContains('master.golongan-pangkat.index', $ruteMaster, 'Menu Golongan Pangkat duplikat sudah dihapus');

        $this->assertNull($menu->firstWhere('label', 'Pengguna'), 'Grup Pengguna dipindah ke menu profil di header');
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

    public function test_login_and_logout_do_not_bloat_audit_log(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $this->post('/login', ['login' => 'superadmin', 'password' => 'salah']);
        $this->post('/login', ['login' => 'superadmin', 'password' => 'password']);
        $this->post('/logout');

        $this->assertSame(0, AuditLog::count());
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
