<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\CloudinaryService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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
     * Pendaftaran penyewa baru dengan verifikasi 2-langkah (Email & Nomor HP) dan tercatat di audit_log.
     */
    public function test_register_creates_new_penyewa_and_logs_audit(): void
    {
        $uniqueEmail = 'user.baru.' . time() . '@example.com';
        $uniquePhone = '0812' . rand(10000000, 99999999);

        $response = $this->post(route('register.post'), [
            'form_type' => 'register',
            'nama' => 'Penyewa Pengujian',
            'email' => $uniqueEmail,
            'no_hp' => $uniquePhone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'setuju' => '1',
        ]);

        $response->assertRedirect(route('auth.verifikasi'));

        $this->assertDatabaseHas('users', [
            'email' => $uniqueEmail,
            'nama' => 'Penyewa Pengujian',
            'role' => User::ROLE_PENYEWA,
        ]);

        $user = User::where('email', $uniqueEmail)->first();
        $this->assertNotNull($user->email_otp);

        $this->assertDatabaseHas('audit_log', [
            'user_id' => $user->id,
            'role' => User::ROLE_PENYEWA,
            'aksi' => 'REGISTER_2_LANGKAH',
        ]);

        // Verifikasi 2-langkah OTP (Khusus Email OTP tanpa SMS berbayar)
        $responseOtp = $this->withSession(['pending_verification_user_id' => $user->id])
            ->post(route('auth.verifikasi.post'), [
                'email_otp' => $user->email_otp,
            ]);

        $responseOtp->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($user);

        $userFresh = $user->fresh();
        $this->assertNotNull($userFresh->email_verified_at);
        $this->assertNotNull($userFresh->phone_verified_at);
        $this->assertTrue($userFresh->isFullyVerified());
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

        $response = $this->get(route('oauth.callback', ['provider' => 'google', 'code' => 'kode-uji']));
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    /**
     * Callback Google yang dibatalkan tidak meneruskan error teknis dari provider.
     */
    public function test_google_oauth_cancellation_redirects_to_login_with_info_message(): void
    {
        $response = $this->get(route('oauth.callback', [
            'provider' => 'google',
            'error' => 'access_denied',
        ]));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('info', 'Login dibatalkan.');
        $this->assertGuest();
    }

    /**
     * Callback Facebook tanpa authorization code tidak memanggil provider OAuth.
     */
    public function test_facebook_oauth_callback_without_code_redirects_to_login_with_info_message(): void
    {
        $response = $this->get(route('oauth.callback', ['provider' => 'facebook']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('info', 'Login dibatalkan.');
        $this->assertGuest();
    }

    /**
     * Kegagalan autentikasi OAuth tidak menampilkan detail exception kepada pengguna.
     */
    public function test_oauth_authentication_failure_redirects_with_friendly_error_message(): void
    {
        $provider = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
        $provider->shouldReceive('user')->once()->andThrow(new \Exception('Missing authorization code'));

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $response = $this->get(route('oauth.callback', ['provider' => 'google', 'code' => 'kode-uji']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Login via Google tidak dapat diproses. Silakan coba lagi.');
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

        $response = $this->get(route('oauth.callback', ['provider' => 'google', 'code' => 'kode-uji']));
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

    /**
     * Nomor telepon tidak terkunci jika pendaftar sebelumnya belum selesai verifikasi 2 langkah.
     */
    public function test_unverified_phone_number_is_not_locked_for_new_registration(): void
    {
        config(['services.brevo.key' => 'brevo-test-key']);
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response([], 201)]);

        $sharedPhone = '081299887766';
        $email1 = 'unverified_first_' . time() . '@test.com';
        $email2 = 'verified_second_' . time() . '@test.com';

        // Registrasi pertama dengan nomor HP $sharedPhone tapi proses verifikasi OTP tidak diselesaikan
        $res1 = $this->post(route('register.post'), [
            'nama' => 'Pendaftar Gagal 1',
            'email' => $email1,
            'no_hp' => $sharedPhone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'setuju' => '1',
        ]);
        $res1->assertRedirect(route('auth.verifikasi'));

        $user1 = User::where('email', $email1)->first();
        $this->assertNotNull($user1);
        $this->assertFalse($user1->isFullyVerified());

        // Registrasi kedua menggunakan email berbeda dengan nomor HP yang SAMA
        $res2 = $this->post(route('register.post'), [
            'nama' => 'Pendaftar Baru 2',
            'email' => $email2,
            'no_hp' => $sharedPhone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'setuju' => '1',
        ]);
        $res2->assertRedirect(route('auth.verifikasi'));

        // Akun lama yang belum terverifikasi dibersihkan, dan akun baru berhasil memegang nomor HP tersebut
        $this->assertDatabaseMissing('users', ['id' => $user1->id]);
        $this->assertDatabaseHas('users', [
            'email' => $email2,
            'no_hp' => $sharedPhone,
        ]);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'CLEANUP_UNVERIFIED_REGISTRATION',
        ]);
    }

    /**
     * Pengiriman & kirim ulang OTP email memicu mailer, mencatat audit log, dan memberi umpan balik UI.
     */
    public function test_pengiriman_dan_resend_otp_mencatat_audit_log_dan_memberi_feedback_ke_ui(): void
    {
        config(['services.brevo.key' => 'brevo-test-key']);
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response([], 201)]);

        $email = 'otp_user_' . time() . '@test.com';
        $phone = '081377889900';

        $resReg = $this->post(route('register.post'), [
            'nama' => 'Penyewa Uji OTP',
            'email' => $email,
            'no_hp' => $phone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'setuju' => '1',
        ]);
        $resReg->assertRedirect(route('auth.verifikasi'));
        $resReg->assertSessionHas('success');

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'EMAIL_OTP_TERKIRIM',
        ]);

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        // Uji tombol Kirim Ulang OTP
        $resResend = $this->post(route('auth.verifikasi.resend'));
        $resResend->assertRedirect();
        $resResend->assertSessionHas('success');

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'RESEND_OTP_SUKSES',
        ]);

        // Halaman /verifikasi dapat dirender dengan alert success
        $resPage = $this->get(route('auth.verifikasi'));
        $resPage->assertStatus(200);
        $resPage->assertSee('Verifikasi Kode OTP');
        Http::assertSentCount(3);
    }

    public function test_login_penyewa_lama_tidak_mengirim_email_sambutan_atau_notifikasi(): void
    {
        config(['services.brevo.key' => 'brevo-test-key']);
        Http::fake();

        $penyewa = User::where('role', User::ROLE_PENYEWA)->firstOrFail();

        $this->post(route('login.post'), [
            'email' => $penyewa->email,
            'password' => 'password',
        ])->assertRedirect(route('beranda'));

        Http::assertNothingSent();
    }

    public function test_login_staf_mengirim_satu_notifikasi_ke_admin_dalam_dua_belas_jam(): void
    {
        config([
            'services.brevo.key' => 'brevo-test-key',
            'mail.admin_notification_email' => 'garesvenue@gmail.com',
        ]);
        Cache::forget('staff_login_mail_' . User::where('role', User::ROLE_ADMIN)->value('id'));
        Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response([], 201)]);

        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $this->post(route('login.post'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.post'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => data_get($request->data(), 'to.0.email') === 'garesvenue@gmail.com');
    }
}
