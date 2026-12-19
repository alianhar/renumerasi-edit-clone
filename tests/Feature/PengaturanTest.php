<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    }

    public function test_guest_and_pegawai_cannot_access_settings(): void
    {
        $this->get(route('pengaturan.index'))->assertRedirect(route('login'));
        $this->putJson(route('pengaturan.update'), ['nama_aplikasi' => 'Uji'])->assertUnauthorized();

        $pegawai = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $this->actingAs($pegawai)->get(route('pengaturan.index'))->assertForbidden();
        $this->actingAs($pegawai)->putJson(route('pengaturan.update'), ['nama_aplikasi' => 'Uji'])->assertForbidden();
    }

    public function test_admin_can_see_general_settings_page(): void
    {
        $this->actingAs($this->admin())->get(route('pengaturan.index'))
            ->assertOk()
            ->assertViewIs('pengaturan.index')
            ->assertSee('Pengaturan Umum')
            ->assertSee('Nama aplikasi')
            ->assertSee('Nama instansi')
            ->assertSee('Deskripsi singkat aplikasi')
            ->assertSee('Logo Aplikasi')
            ->assertSee('Simpan Pengaturan');
    }

    public function test_admin_can_update_identity_and_upload_logo(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('logo.png', 120, 120)->size(400);

        $this->actingAs($this->admin())->putJson(route('pengaturan.update'), [
            'nama_aplikasi' => 'Aplikasi Uji',
            'nama_instansi' => 'Instansi Uji',
            'deskripsi_singkat' => 'Deskripsi singkat uji untuk pratinjau.',
            'logo' => $file,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama_aplikasi', 'Aplikasi Uji')
            ->assertJsonPath('data.nama_instansi', 'Instansi Uji');

        $pengaturan = Pengaturan::query()->firstOrFail();
        $this->assertSame('Aplikasi Uji', $pengaturan->nama_aplikasi);
        $this->assertSame('Instansi Uji', $pengaturan->nama_instansi);
        $this->assertSame('Deskripsi singkat uji untuk pratinjau.', $pengaturan->deskripsi_singkat);
        $this->assertNotNull($pengaturan->logo_path);
        Storage::disk('public')->assertExists($pengaturan->logo_path);
        $this->assertSame(1, AuditLog::where('entitas_tabel', 'pengaturan')->where('aksi', 'CREATE')->count());

        // Sidebar, judul halaman, dan halaman masuk memakai pengaturan terbaru.
        $this->actingAs($this->admin())->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Aplikasi Uji')
            ->assertSeeText('Instansi Uji')
            ->assertSee($pengaturan->logo_url, false);

        Auth::logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Masuk ke Aplikasi Uji')
            ->assertSeeText('Instansi Uji')
            ->assertSeeText('Deskripsi singkat uji untuk pratinjau.');

        $this->get(route('pengaturan.logo'))->assertOk();
    }

    public function test_replacing_and_removing_logo_cleans_up_storage(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->putJson(route('pengaturan.update'), [
            'nama_aplikasi' => 'Aplikasi Uji',
            'logo' => UploadedFile::fake()->image('logo-pertama.png', 80, 80),
        ])->assertOk();
        $pathPertama = Pengaturan::query()->firstOrFail()->logo_path;
        Storage::disk('public')->assertExists($pathPertama);

        $this->actingAs($admin)->putJson(route('pengaturan.update'), [
            'nama_aplikasi' => 'Aplikasi Uji',
            'logo' => UploadedFile::fake()->image('logo-kedua.png', 80, 80),
        ])->assertOk();
        $pathKedua = Pengaturan::query()->firstOrFail()->logo_path;
        $this->assertNotSame($pathPertama, $pathKedua);
        Storage::disk('public')->assertMissing($pathPertama);
        Storage::disk('public')->assertExists($pathKedua);

        $this->actingAs($admin)->putJson(route('pengaturan.update'), [
            'nama_aplikasi' => 'Aplikasi Uji',
            'hapus_logo' => true,
        ])->assertOk();
        $this->assertNull(Pengaturan::query()->firstOrFail()->logo_path);
        Storage::disk('public')->assertMissing($pathKedua);
        $this->assertSame(2, AuditLog::where('entitas_tabel', 'pengaturan')->where('aksi', 'UPDATE')->count());
    }

    public function test_settings_validation_messages_are_in_indonesian(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->putJson(route('pengaturan.update'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama_aplikasi.0', 'Nama aplikasi wajib diisi.');

        $this->actingAs($admin)->putJson(route('pengaturan.update'), [
            'nama_aplikasi' => 'Aplikasi Uji',
            'logo' => UploadedFile::fake()->create('logo.txt', 10, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors('logo');
    }
}
