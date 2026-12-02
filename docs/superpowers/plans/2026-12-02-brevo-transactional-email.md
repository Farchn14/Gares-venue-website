# Brevo Transactional Email Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengirim seluruh email Garés melalui Brevo Transactional API via HTTPS tanpa mengubah database atau desain Blade email.

**Architecture:** `BrevoMailService` menjadi satu-satunya gateway pengiriman. Controller dan command hanya memberikan penerima, subjek, view Blade, serta data; service merender HTML, membangun teks polos, lalu mengirim payload Brevo yang konsisten. Cache menjaga notifikasi login staf dan pengingat E-Ticket idempoten.

**Tech Stack:** Laravel 13, HTTP client Laravel, Blade, Cache, PHPUnit.

---

### Task 1: Konfigurasi dan kontrak Brevo

**Files:**
- Modify: `.env.example`, `.env`, `config/services.php`, `config/mail.php`
- Create: `tests/Unit/BrevoMailServiceTest.php`

- [ ] **Step 1: Tulis test gagal untuk payload Brevo.**

```php
Http::fake(['https://api.brevo.com/v3/smtp/email' => Http::response([], 201)]);
$sent = app(BrevoMailService::class)->sendView('penyewa@example.test', 'Subjek uji', 'emails.verifikasi-otp', ['user' => $user, 'otp' => '123456']);
$this->assertTrue($sent);
Http::assertSent(fn ($request) => $request->hasHeader('api-key', 'brevo-test-key')
    && data_get($request->data(), 'sender.email') === 'garesvenue@gmail.com'
    && data_get($request->data(), 'replyTo.email') === 'garesvenue@gmail.com'
    && filled(data_get($request->data(), 'htmlContent'))
    && filled(data_get($request->data(), 'textContent')));
```

- [ ] **Step 2: Jalankan `php artisan test tests/Unit/BrevoMailServiceTest.php`; test harus gagal karena kelas belum ada.**
- [ ] **Step 3: Tambahkan konfigurasi `BREVO_API_KEY`, identitas pengirim, serta `admin_notification_email`; implementasikan service dengan timeout 10 detik dan kegagalan non-fatal.**
- [ ] **Step 4: Jalankan kembali test unit; test harus lulus.**

### Task 2: Migrasi semua pemanggilan pengiriman

**Files:**
- Modify: `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/PetugasController.php`, `app/Http/Controllers/PenyewaController.php`
- Modify: `resources/views/emails/e-ticket-confirmed.blade.php`, `app/Services/BarcodeService.php`
- Modify: `tests/Feature/AuthAndRoleTest.php`, `tests/Feature/PenyewaAndPaymentTest.php`

- [ ] **Step 1: Tulis test gagal yang memalsukan HTTP dan membuktikan login penyewa lama tidak mengirim email, login staf mengirim maksimal satu notifikasi ke admin per 12 jam, serta E-Ticket memakai endpoint Brevo.**
- [ ] **Step 2: Jalankan test spesifik dan pastikan gagal atas perilaku SMTP lama.**
- [ ] **Step 3: Ganti seluruh `Mail::...` dengan service, kirim sambutan hanya saat `wasRecentlyCreated`, batasi notifikasi login staf dengan `Cache::add`, dan hapus semua pengiriman logout.**
- [ ] **Step 4: Gunakan URL barcode HTTPS sebagai `<img>` pada template E-Ticket; pertahankan QR, tata letak, dan warna.**
- [ ] **Step 5: Jalankan test spesifik sampai lulus.**

### Task 3: Pengingat terjadwal dan verifikasi

**Files:**
- Modify: `app/Console/Commands/SendBookingRemindersCommand.php`
- Verify: `routes/console.php`, `tests/Feature/PenyewaAndPaymentTest.php`

- [ ] **Step 1: Tulis test gagal yang memalsukan Brevo dan menjalankan `booking:send-reminders` dua kali; request kedua tidak boleh dibuat.**
- [ ] **Step 2: Jalankan test spesifik dan pastikan gagal karena command masih memakai mailer.**
- [ ] **Step 3: Kirim melalui service dan gunakan `Cache::add('eticket_reminder_sent_'.$booking->id, true, now()->addDays(7))`; hapus marker jika pengiriman gagal.**
- [ ] **Step 4: Jalankan test feature, seluruh suite terkait, `php artisan config:cache`, dan `php artisan schedule:list`.**
