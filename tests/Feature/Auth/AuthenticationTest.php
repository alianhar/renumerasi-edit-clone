<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_displayed_for_guests(): void
    {
        $this->get('/')->assertOk()->assertViewIs('auth.index');
    }

    public function test_super_admin_seeder_creates_a_super_admin_account(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $user = User::where('username', 'superadmin')->first();

        $this->assertNotNull($user);
        $this->assertSame('super_admin', $user->role);
        $this->assertTrue($user->isSuperAdmin());
    }

    public function test_super_admin_can_login_with_username(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $response = $this->post('/login', [
            'login' => 'superadmin',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_super_admin_can_login_with_email(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $response = $this->post('/login', [
            'login' => 'superadmin@uinsu.ac.id',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $response = $this->from('/')->post('/login', [
            'login' => 'superadmin',
            'password' => 'kata-sandi-salah',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_requires_login_and_password(): void
    {
        $response = $this->from('/')->post('/login', []);

        $response->assertRedirect('/');
        $response->assertSessionHasErrors(['login', 'password']);
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_too_many_failed_attempts(): void
    {
        $this->seed(SuperAdminSeeder::class);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/')->post('/login', [
                'login' => 'superadmin',
                'password' => 'kata-sandi-salah',
            ]);
        }

        $response = $this->from('/')->post('/login', [
            'login' => 'superadmin',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertViewIs('dashboard.index');
    }

    public function test_authenticated_user_is_redirected_from_login_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
