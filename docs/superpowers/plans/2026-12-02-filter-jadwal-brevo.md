# Filter Jadwal Penyewa dan Payload Brevo Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menampilkan cabor dan jumlah jadwal yang tepat untuk court dalam satu GOR, memakai rentang operasional aktual, serta menjaga identitas pengirim Brevo resmi.

**Architecture:** `PenyewaController` menghimpun data cabor dan metadata sesi dari sumber slot yang sama. Blade hanya menerima data tambahan dan atribut data; JavaScript memfilter seluruh representasi slot dan menghitung ulang label per kartu tanpa mengubah struktur layout. `BrevoMailService` mempertahankan sender dari konfigurasi dan menangani reply-to sebagai header balasan yang terpisah.

**Tech Stack:** PHP 8.3/Laravel 13, Blade, JavaScript browser, PHPUnit 12, Laravel HTTP fake.

---

### Task 1: Kontrak cabor venue dan metadata sesi

**Files:**
- Modify: `tests/Feature/PenyewaAndPaymentTest.php`
- Modify: `app/Http/Controllers/PenyewaController.php`

- [ ] **Step 1: Tulis test gagal untuk daftar cabor GOR dan metadata sesi.**

```php
public function test_detail_venue_lists_only_its_courts_sports_and_slots_expose_operational_session_meta(): void
{
    $this->lapangan->update(['gor_kode' => 'GOR-FILTER']);
    $padel = JenisLapangan::factory()->create(['nama' => 'Padel']);
    Lapangan::factory()->create([
        'gor_kode' => 'GOR-FILTER', 'jenis_lapangan_id' => $padel->id,
        'jam_buka_weekday' => '09:00:00', 'jam_tutup_weekday' => '21:00:00',
        'jam_mulai_lampu' => '18:00:00',
    ]);

    $this->get(route('lapangan.show', $this->lapangan))
        ->assertOk()->assertSee('Padel')->assertSee('data-cabor-tokens=', false);

    $this->getJson(route('lapangan.slots.json', ['lapangan' => $this->lapangan, 'tanggal' => '2026-12-07']))
        ->assertOk()->assertJsonPath('session_meta.open', '09:00')
        ->assertJsonPath('session_meta.lampu', '18:00')->assertJsonPath('session_meta.close', '21:00');
}
```

- [ ] **Step 2: Jalankan test dan pastikan gagal karena kontrak baru belum ada.**

Run: `php artisan test tests/Feature/PenyewaAndPaymentTest.php --filter=detail_venue_lists_only_its_courts_sports`

Expected: FAIL pada `session_meta` atau atribut `data-cabor-tokens`.

- [ ] **Step 3: Implementasikan sumber metadata tunggal.**

Tambahkan `sessionMetaForCourt(Lapangan $court, Carbon $date): array` yang mengambil jam weekday/weekend, memformat `H:i`, dan menerapkan fallback aman 08:00, 17:00, 22:00. Di `detail()`, bentuk daftar cabor menggunakan `$gorCourts->flatMap(fn (Lapangan $court) => $court->daftar_cabang_olahraga)->filter()->unique()->values()`; kirimkan bersama metadata ke view. Di endpoint JSON, sertakan `session_meta` dari helper itu.

- [ ] **Step 4: Jalankan ulang test kontrak.**

Run: `php artisan test tests/Feature/PenyewaAndPaymentTest.php --filter=detail_venue_lists_only_its_courts_sports`

Expected: PASS.

- [ ] **Step 5: Commit kontrak backend.**

```bash
git add app/Http/Controllers/PenyewaController.php tests/Feature/PenyewaAndPaymentTest.php
git commit -m "feat: expose venue sports and session metadata"
```

### Task 2: Filter Blade/JavaScript dan hitungan tersedia

**Files:**
- Modify: `tests/Feature/PenyewaAndPaymentTest.php`
- Modify: `resources/views/penyewa/detail-lapangan.blade.php`

- [ ] **Step 1: Tulis test gagal untuk kontrak filter antarmuka.**

```php
public function test_detail_venue_marks_all_slots_for_session_filter_and_syncs_available_count(): void
{
    $this->get(route('lapangan.show', $this->lapangan))
        ->assertOk()
        ->assertSee('data-session=', false)
        ->assertSee('data-available=', false)
        ->assertSee('function refreshAvailableScheduleCount', false)
        ->assertSee('sessionMeta.open', false)
        ->assertSee('data-cabor-tokens=', false);
}
```

- [ ] **Step 2: Jalankan test dan pastikan gagal.**

Run: `php artisan test tests/Feature/PenyewaAndPaymentTest.php --filter=marks_all_slots_for_session_filter`

Expected: FAIL karena atribut slot dan fungsi penyegaran belum ada.

- [ ] **Step 3: Terapkan atribut dan fungsi minimal tanpa mengubah kelas layout.**

Tampilkan `availableSports` di modal. Tambahkan `data-cabor-tokens` JSON ke kartu dan cocokkan kategori terhadap array token yang tepat. Tambahkan `data-slot-entry`, `data-session`, dan `data-available` pada slot tersedia dan booked, baik untuk Blade awal maupun `renderCourtSlots()`.

Implementasikan:
```javascript
function refreshAvailableScheduleCount(card) {
    const available = [...card.querySelectorAll('[data-slot-entry][data-available="true"]')]
        .filter((slot) => slot.style.display !== 'none').length;
    const label = card.querySelector('[id^="label-tersedia-"]');
    if (label) label.textContent = `${available} Jadwal Tersedia`;
}
```

Perbarui label modal dari `sessionMeta`. Saat respons AJAX tiba, set metadata baru dan terapkan ulang filter aktif dengan argumen agar modal tidak ditutup/dibuka.

- [ ] **Step 4: Jalankan test kontrak Blade.**

Run: `php artisan test tests/Feature/PenyewaAndPaymentTest.php --filter=marks_all_slots_for_session_filter`

Expected: PASS.

- [ ] **Step 5: Commit filter antarmuka.**

```bash
git add resources/views/penyewa/detail-lapangan.blade.php tests/Feature/PenyewaAndPaymentTest.php
git commit -m "fix: sync venue court and time filters"
```

### Task 3: Kontrak sender dan reply-to Brevo

**Files:**
- Modify: `tests/Feature/BrevoMailServiceTest.php`
- Modify: `app/Services/BrevoMailService.php`
- Modify: `app/Http/Controllers/PenyewaController.php`

- [ ] **Step 1: Tulis test gagal untuk sender resmi ketika reply-to pelapor dipakai.**

```php
Http::assertSent(fn ($request) =>
    data_get($request->data(), 'sender.email') === 'garesvenue@gmail.com'
    && data_get($request->data(), 'sender.name') === 'Garés Venue'
    && data_get($request->data(), 'replyTo.email') === 'pelapor@example.test'
);
```

Tambahkan pula test bahwa reply-to email tidak valid kembali ke alamat resmi.

- [ ] **Step 2: Jalankan test dan pastikan gagal sebelum kontrak payload diterapkan.**

Run: `php artisan test tests/Feature/BrevoMailServiceTest.php --filter=reply_to`

Expected: FAIL bila fallback atau pemisahan sender/reply-to belum ada.

- [ ] **Step 3: Tegaskan pemisahan sender dan reply-to di service.**

Bentuk `$sender` dari `mail.from.address` dan `mail.from.name`; gunakan untuk `sender` tanpa pengecualian. Tambahkan helper private `resolveReplyTo(?array $replyTo, array $sender): array` yang menerima hanya email valid dan fallback ke `$sender`. Panggilan keluhan tetap mengirim pelapor sebagai reply-to, bukan sender.

- [ ] **Step 4: Jalankan test Brevo.**

Run: `php artisan test tests/Feature/BrevoMailServiceTest.php`

Expected: PASS.

- [ ] **Step 5: Commit kontrak payload.**

```bash
git add app/Services/BrevoMailService.php app/Http/Controllers/PenyewaController.php tests/Feature/BrevoMailServiceTest.php
git commit -m "fix: preserve official Brevo sender identity"
```

### Task 4: Verifikasi regresi

**Files:**
- Verify only: `app/Http/Controllers/PenyewaController.php`
- Verify only: `resources/views/penyewa/detail-lapangan.blade.php`
- Verify only: `app/Services/BrevoMailService.php`

- [ ] **Step 1: Format file PHP yang berubah.**

Run: `vendor/bin/pint app/Http/Controllers/PenyewaController.php app/Services/BrevoMailService.php tests/Feature/PenyewaAndPaymentTest.php tests/Feature/BrevoMailServiceTest.php`

Expected: exit code 0.

- [ ] **Step 2: Jalankan seluruh test feature terkait.**

Run: `php artisan test tests/Feature/PenyewaAndPaymentTest.php tests/Feature/BrevoMailServiceTest.php`

Expected: PASS tanpa kegagalan.

- [ ] **Step 3: Periksa perubahan akhir.**

Run: `git diff --check; git status --short; git diff -- app/Http/Controllers/PenyewaController.php resources/views/penyewa/detail-lapangan.blade.php app/Services/BrevoMailService.php`

Expected: tidak ada whitespace error; tidak ada migrasi, seeder, atau skema yang berubah.

- [ ] **Step 4: Commit verifikasi akhir.**

```bash
git add app/Http/Controllers/PenyewaController.php resources/views/penyewa/detail-lapangan.blade.php app/Services/BrevoMailService.php tests/Feature/PenyewaAndPaymentTest.php tests/Feature/BrevoMailServiceTest.php
git commit -m "fix: align venue filters and email sender"
```

