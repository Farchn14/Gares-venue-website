<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\CloudinaryService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    /**
     * Halaman login & register dapat dirender tanpa error.
     */
    public function test_auth_page_renders_successfully(): void
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertSee('Selamat Datang!');
        $response->assertSee('Daftar Akun Baru');
        $response->assertSee('Login With Google');
        $response->assertSee('Login With Facebook');
    }

    /**
     * Admin login diarahkan ke dashboard admin dan dicatat ke audit_log.
     */
    public function test_admin_can_login_and_redirects_to_admin_area(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        $response = $this->post(route('login.post'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        // Pastikan tercatat di audit_log
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $admin->id,
            'role' => User::ROLE_ADMIN,
            'aksi' => 'LOGIN',
        ]);
    }

    /**
     * Petugas login diarahkan ke dashboard petugas.
     */
    public function test_petugas_can_login_and_redirects_to_petugas_area(): void
    {
        $petugas = User::where('role', User::ROLE_PETUGAS)->first();

        $response = $this->post(route('login.post'), [
            'email' => $petugas->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('petugas.dashboard'));
        $this->assertAuthenticatedAs($petugas);
    }

    /**
     * Penyewa login diarahkan ke beranda penyewa.
     */
    public function test_penyewa_can_login_and_redirects_to_beranda(): void
    {
        $penyewa = User::where('role', User::ROLE_PENYEWA)->first();

        $response = $this->post(route('login.post'), [
            'email' => $penyewa->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($penyewa);
    }

    /**
     * Pendaftaran penyewa baru berhasil, role penyewa, dan tercatat di audit_log.
     */
    public function test_register_creates_new_penyewa_and_logs_audit(): void
    {
        $uniqueEmail = 'user.baru.' . time() . '@example.com';

        $response = $this->post(route('register.post'), [
            'form_type' => 'register',
            'nama' => 'Penyewa Pengujian',
            'email' => $uniqueEmail,
            'no_hp' => '081234567899',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'setuju' => '1',
        ]);

        $response->assertRedirect(route('beranda'));

        $this->assertDatabaseHas('users', [
            'email' => $uniqueEmail,
            'nama' => 'Penyewa Pengujian',
            'role' => User::ROLE_PENYEWA,
        ]);

        $user = User::where('email', $uniqueEmail)->first();
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('audit_log', [
            'user_id' => $user->id,
            'role' => User::ROLE_PENYEWA,
            'aksi' => 'REGISTER',
        ]);
    }

    /**
     * Role Middleware mencegah penyewa mengakses halaman admin.
     */
    public function test_penyewa_cannot_access_admin_dashboard(): void
    {
        $penyewa = User::where('role', User::ROLE_PENYEWA)->first();

        $response = $this->actingAs($penyewa)->get(route('admin.lapangan'));
        $response->assertRedirect(route('beranda'));
    }

    /**
     * Role Middleware mencegah penyewa mengakses halaman petugas.
     */
    public function test_penyewa_cannot_access_petugas_dashboard(): void
    {
        $penyewa = User::where('role', User::ROLE_PENYEWA)->first();

        $response = $this->actingAs($penyewa)->get(route('petugas.kalender'));
        $response->assertRedirect(route('beranda'));
    }

    /**
     * Social login menolak akun yang terdaftar sebagai admin atau petugas.
     */
    public function test_social_login_rejects_admin_or_petugas_email(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        $abstractUser = Mockery::mock(SocialiteUser::class);
        $abstractUser->shouldReceive('getId')->andReturn('google_12345');
        $abstractUser->shouldReceive('getEmail')->andReturn($admin->email);
        $abstractUser->shouldReceive('getName')->andReturn('Admin OAuth');
        $abstractUser->shouldReceive('getNickname')->andReturn('admin');

        $provider = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('oauth.callback', 'google'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    /**
     * Social login berhasil untuk penyewa yang sudah ada atau membuat akun baru otomatis.
     */
    public function test_social_login_creates_new_penyewa_if_not_exists(): void
    {
        $oauthEmail = 'oauth.penyewa.' . time() . '@gmail.com';

        $abstractUser = Mockery::mock(SocialiteUser::class);
        $abstractUser->shouldReceive('getId')->andReturn('google_67890');
        $abstractUser->shouldReceive('getEmail')->andReturn($oauthEmail);
        $abstractUser->shouldReceive('getName')->andReturn('OAuth User');
        $abstractUser->shouldReceive('getNickname')->andReturn('oauth_user');

        $provider = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('oauth.callback', 'google'));
        $response->assertRedirect(route('beranda'));

        $this->assertDatabaseHas('users', [
            'email' => $oauthEmail,
            'role' => User::ROLE_PENYEWA,
        ]);

        $user = User::where('email', $oauthEmail)->first();
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Social login Facebook menangani user tanpa email secara aman tanpa crash.
     */
    public function test_facebook_oauth_handles_missing_email_safely(): void
    {
        $fakeFbId = 'fb_' . time() . '_' . rand(100, 999);

        $abstractUser = Mockery::mock(SocialiteUser::class);
        $abstractUser->shouldReceive('getId')->andReturn($fakeFbId);
        $abstractUser->shouldReceive('getEmail')->andReturn(null);
        $abstractUser->shouldReceive('getName')->andReturn('Facebook User No Email');
        $abstractUser->shouldReceive('getNickname')->andReturn('fb_no_email');

        $provider = Mockery::mock('Laravel\Socialite\Two\FacebookProvider');
        $provider->shouldReceive('user')->andReturn($abstractUser);

        Socialite::shouldReceive('driver')->with('facebook')->andReturn($provider);

        $response = $this->get(route('oauth.callback', 'facebook'));
        $response->assertRedirect(route('beranda'));

        $expectedEmail = "facebook_{$fakeFbId}@oauth.gares.id";
        $this->assertDatabaseHas('users', [
            'email' => $expectedEmail,
            'role' => User::ROLE_PENYEWA,
        ]);

        $user = User::where('email', $expectedEmail)->first();
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Cloudinary service fallback ke penyimpanan lokal disk public jika kredensial kosong.
     */
    public function test_cloudinary_service_fallback_to_local_storage(): void
    {
        Storage::fake('public');

        $service = new CloudinaryService();
        $file = UploadedFile::fake()->create('court_venue.jpg', 100, 'image/jpeg');

        $url = $service->upload($file, 'venues');

        $this->assertNotEmpty($url);
        $this->assertStringContainsString('storage/uploads/venues', $url);
    }
}
