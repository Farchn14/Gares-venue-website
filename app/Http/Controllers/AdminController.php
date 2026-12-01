<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\JenisLapangan;
use App\Models\Lapangan;
use App\Models\Tarif;
use App\Models\User;
use App\Services\CloudinaryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    protected CloudinaryService $cloudinaryService;

    public function __construct(CloudinaryService $cloudinaryService)
    {
        $this->cloudinaryService = $cloudinaryService;
    }

    // =========================================================
    // 1. MODUL LAPANGAN & TARIF (KATALOG GOR & VENUE)
    // =========================================================

    /**
     * Tampilan daftar GOR / Lapangan & Tarif (Grid Card Venue + Filter).
     */
    public function lapangan(Request $request)
    {
        $cari = trim($request->query('cari', ''));
        $kategoriId = $request->query('kategori');
        $kotaFilter = $request->query('kota');
        $sort = $request->query('sort', 'populer');

        // Query court untuk diagregasi per GOR (gor_kode)
        $query = Lapangan::with(['jenisLapangan', 'tarif']);

        if (!empty($cari)) {
            $query->where(function ($q) use ($cari) {
                $q->where('nama_gor', 'like', "%{$cari}%")
                  ->orWhere('nama_court', 'like', "%{$cari}%")
                  ->orWhere('gor_kode', 'like', "%{$cari}%")
                  ->orWhere('kota', 'like', "%{$cari}%");
            });
        }

        if (!empty($kategoriId)) {
            $query->where('jenis_lapangan_id', $kategoriId);
        }

        if (!empty($kotaFilter)) {
            $query->where('kota', $kotaFilter);
        }

        $allCourts = $query->get();

        // Kelompokkan per GOR (gor_kode)
        $venuesCollection = $allCourts->groupBy('gor_kode')->map(function ($courts, $gorKode) {
            $first = $courts->first();
            $minTarif = $courts->flatMap->tarif->min('harga') ?? 0;
            $maxTarif = $courts->flatMap->tarif->max('harga') ?? 0;
            $sportCategories = $courts->flatMap(fn($c) => $c->daftar_cabang_olahraga)->filter()->unique()->values();

            return (object) [
                'gor_kode' => $gorKode,
                'nama_gor' => $first->nama_gor,
                'kota' => $first->kota,
                'alamat' => $first->alamat,
                'foto_thumbnail' => $first->foto_thumbnail,
                'status' => $first->status,
                'total_court' => $courts->count(),
                'min_tarif' => $minTarif,
                'max_tarif' => $maxTarif,
                'sports' => $sportCategories,
                'rating' => 4.8 + (($first->id % 3) * 0.1),
                'courts' => $courts,
            ];
        });

        // Pengurutan (Sort)
        if ($sort === 'harga_asc') {
            $venuesCollection = $venuesCollection->sortBy('min_tarif')->values();
        } elseif ($sort === 'harga_desc') {
            $venuesCollection = $venuesCollection->sortByDesc('max_tarif')->values();
        } elseif ($sort === 'nama_asc') {
            $venuesCollection = $venuesCollection->sortBy('nama_gor')->values();
        } else {
            // Default: Populer / Terbaru
            $venuesCollection = $venuesCollection->values();
        }

        // Dropdown data
        $categories = JenisLapangan::orderBy('nama')->get();
        $cities = Lapangan::select('kota')->distinct()->whereNotNull('kota')->pluck('kota');

        return view('admin.lapangan', compact('venuesCollection', 'categories', 'cities', 'cari', 'kategoriId', 'kotaFilter', 'sort'));
    }

    /**
     * Form Tambah Lapangan & Court (3 Bagian Sesuai Desain Stitch).
     */
    public function createLapangan()
    {
        $categories = JenisLapangan::orderBy('nama')->get();
        return view('admin.form-lapangan', [
            'isEdit' => false,
            'venue' => null,
            'courts' => [],
            'categories' => $categories,
            'selectedCabangOlahraga' => [],
        ]);
    }

    /**
     * Simpan GOR, Court, dan Tarif Baru ke Database TiDB.
     */
    public function storeLapangan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'gor_kode' => ['nullable', 'string', 'max:50'],
            'nama_gor' => ['required', 'string', 'max:120'],
            'kota' => ['required', 'string', 'max:80'],
            'alamat' => ['required', 'string'],
            'link_maps' => ['nullable', 'string'],
            'deskripsi' => ['nullable', 'string'],
            'aturan_venue' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'fasilitas' => ['nullable', 'array'],
            'custom_fasilitas' => ['nullable', 'string'],
            'jam_buka' => ['nullable', 'required_without:jam_buka_weekday', 'date_format:H:i'],
            'jam_tutup' => ['nullable', 'required_without:jam_tutup_weekday', 'date_format:H:i'],
            'jam_buka_weekday' => ['nullable', 'required_without:jam_buka', 'date_format:H:i'],
            'jam_tutup_weekday' => ['nullable', 'required_without:jam_tutup', 'date_format:H:i'],
            'jam_buka_weekend' => ['nullable', 'date_format:H:i'],
            'jam_tutup_weekend' => ['nullable', 'date_format:H:i'],
            'jam_mulai_lampu' => ['required', 'string'],
            'durasi_menit' => ['required', 'integer', 'min:30', 'max:180'],
            'status' => ['required', 'in:aktif,maintenance,nonaktif'],
            'foto_thumbnail' => ['nullable', 'file', 'image', 'max:5120'],
            'foto_thumbnail_url' => ['nullable', 'string'],
            'foto_gor_galeri' => ['nullable', 'array', 'max:5'],
            'foto_gor_galeri.*' => ['file', 'image', 'max:5120'],
            'foto_gor_galeri_urls' => ['nullable'],
            'cabang_olahraga' => ['nullable', 'array'],
            'cabang_olahraga.*' => ['string', 'max:80'],

            // Pengaturan Tarif Default Venue
            'tarif_weekday_siang' => ['required', 'numeric', 'min:0'],
            'tarif_weekday_malam' => ['required', 'numeric', 'min:0'],
            'tarif_weekend_siang' => ['required', 'numeric', 'min:0'],
            'tarif_weekend_malam' => ['required', 'numeric', 'min:0'],

            // Detail Per Court
            'courts' => ['required', 'array', 'min:1'],
            'courts.*.nama_court' => ['required', 'string', 'max:100'],
            'courts.*.jenis_lapangan_id' => ['required', 'exists:jenis_lapangan,id'],
            'courts.*.tipe_area' => ['required', 'in:Indoor,Outdoor'],
            'courts.*.jenis_lantai' => ['nullable', 'string', 'max:80'],
            'courts.*.luas_court' => ['nullable', 'string', 'max:50'],
            'courts.*.status' => ['required', 'in:aktif,maintenance,nonaktif'],
            'courts.*.foto_court' => ['nullable', 'file', 'image', 'max:5120'],
            'courts.*.foto_court_url' => ['nullable', 'string'],
            'courts.*.foto_court_galeri' => ['nullable', 'array', 'max:3'],
            'courts.*.foto_court_galeri.*' => ['file', 'image', 'max:5120'],
            'courts.*.foto_court_galeri_urls' => ['nullable'],
            'courts.*.tarif_weekday_siang' => ['nullable', 'numeric', 'min:0'],
            'courts.*.tarif_weekday_malam' => ['nullable', 'numeric', 'min:0'],
            'courts.*.tarif_weekend_siang' => ['nullable', 'numeric', 'min:0'],
            'courts.*.tarif_weekend_malam' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Generate gor_kode unik jika kosong
        $gorKode = !empty($validated['gor_kode']) ? strtoupper(trim($validated['gor_kode'])) : 'GOR-' . strtoupper(Str::random(6));

        // Cek keunikan gor_kode
        if (Lapangan::where('gor_kode', $gorKode)->exists()) {
            return back()->withInput()->withErrors(['gor_kode' => 'Kode GOR ini sudah digunakan. Gunakan kode lain.']);
        }

        // Upload foto thumbnail GOR & Galeri GOR (Min 3, Max 5)
        $thumbnailUrl = $validated['foto_thumbnail_url'] ?? null;
        if ($request->hasFile('foto_thumbnail')) {
            $thumbnailUrl = $this->cloudinaryService->upload($request->file('foto_thumbnail'), 'venues/thumbnails');
        }

        $gorGaleri = $this->processGalleryPhotos($request, 'foto_gor_galeri', 'foto_gor_galeri_urls', $thumbnailUrl ? [$thumbnailUrl] : [], 'venues/gor', 3, 5);
        if (empty($gorGaleri) && $thumbnailUrl) {
            $gorGaleri = [$thumbnailUrl];
        }
        if (count($gorGaleri) < 3) {
            $fallbacks = [
                'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=1200&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1526676037777-05a232554f77?w=800&auto=format&fit=crop&q=80',
            ];
            foreach ($fallbacks as $fb) {
                if (!in_array($fb, $gorGaleri)) {
                    $gorGaleri[] = $fb;
                }
                if (count($gorGaleri) >= 3) break;
            }
        }
        $thumbnailUrl = $gorGaleri[0] ?? $thumbnailUrl;

        // Susun fasilitas (default + custom)
        $fasilitas = $validated['fasilitas'] ?? [];
        if (!empty($validated['custom_fasilitas'])) {
            $customArr = array_map('trim', explode(',', $validated['custom_fasilitas']));
            $fasilitas = array_unique(array_merge($fasilitas, array_filter($customArr)));
        }

        // Format waktu
        $weekdayOpen = $validated['jam_buka_weekday'] ?? $validated['jam_buka'];
        $weekdayClose = $validated['jam_tutup_weekday'] ?? $validated['jam_tutup'];
        $weekendOpen = $validated['jam_buka_weekend'] ?? $weekdayOpen;
        $weekendClose = $validated['jam_tutup_weekend'] ?? $weekdayClose;
        if ($weekdayClose <= $weekdayOpen || $weekendClose <= $weekendOpen) {
            return back()->withInput()->withErrors(['jam_tutup_weekday' => 'Jam tutup harus lebih akhir daripada jam buka untuk weekday dan weekend.']);
        }
        $jamBuka = $weekdayOpen . ':00';
        $jamTutup = $weekdayClose . ':00';
        $jamMulaiLampu = strlen($validated['jam_mulai_lampu']) === 5 ? $validated['jam_mulai_lampu'] . ':00' : $validated['jam_mulai_lampu'];

        $cabangOlahraga = $request->input('cabang_olahraga', []);
        if (empty($cabangOlahraga) && !empty($validated['courts'])) {
            $catIds = collect($validated['courts'])->pluck('jenis_lapangan_id')->unique()->all();
            $cabangOlahraga = JenisLapangan::whereIn('id', $catIds)->pluck('nama')->all();
        }

        DB::beginTransaction();
        try {
            $createdCourtNames = [];

            foreach ($validated['courts'] as $index => $courtData) {
                // Upload foto spesifik court & Galeri Court (Min 1, Max 3)
                $courtPhotoUrl = $courtData['foto_court_url'] ?? null;
                if ($request->hasFile("courts.{$index}.foto_court")) {
                    $courtPhotoUrl = $this->cloudinaryService->upload($request->file("courts.{$index}.foto_court"), 'venues/courts');
                }

                $courtGaleri = $this->processGalleryPhotos($request, "courts.{$index}.foto_court_galeri", "courts.{$index}.foto_court_galeri_urls", $courtPhotoUrl ? [$courtPhotoUrl] : [], 'venues/courts', 1, 3);
                if (empty($courtGaleri) && $courtPhotoUrl) {
                    $courtGaleri = [$courtPhotoUrl];
                }
                if (empty($courtGaleri)) {
                    $courtGaleri = ['https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800&auto=format&fit=crop&q=80'];
                }
                $courtPhotoUrl = $courtGaleri[0] ?? $courtPhotoUrl;

                $lapangan = Lapangan::create([
                    'gor_kode' => $gorKode,
                    'nama_gor' => $validated['nama_gor'],
                    'nama_court' => $courtData['nama_court'],
                    'jenis_lapangan_id' => $courtData['jenis_lapangan_id'],
                    'kota' => $validated['kota'],
                    'alamat' => $validated['alamat'],
                    'link_maps' => $validated['link_maps'] ?? null,
                    'foto_thumbnail' => $thumbnailUrl,
                    'foto_court' => $courtPhotoUrl,
                    'foto_gor_galeri' => $gorGaleri,
                    'foto_court_galeri' => $courtGaleri,
                    'cabang_olahraga' => $cabangOlahraga,
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'aturan_venue' => $validated['aturan_venue'] ?? null,
                    'catatan' => $validated['catatan'] ?? null,
                    'fasilitas' => $fasilitas,
                    'tipe_area' => $courtData['tipe_area'],
                    'jenis_lantai' => $courtData['jenis_lantai'] ?? null,
                    'luas_court' => $courtData['luas_court'] ?? null,
                    'jam_buka' => $jamBuka,
                    'jam_tutup' => $jamTutup,
                    'jam_buka_weekday' => $jamBuka,
                    'jam_tutup_weekday' => $jamTutup,
                    'jam_buka_weekend' => $weekendOpen . ':00',
                    'jam_tutup_weekend' => $weekendClose . ':00',
                    'jam_mulai_lampu' => $jamMulaiLampu,
                    'durasi_menit' => $validated['durasi_menit'],
                    'status' => $courtData['status'] ?? $validated['status'],
                ]);

                // Buat 4 slot tarif untuk court ini
                $weekdaySiang = $courtData['tarif_weekday_siang'] ?? $validated['tarif_weekday_siang'];
                $weekdayMalam = $courtData['tarif_weekday_malam'] ?? $validated['tarif_weekday_malam'];
                $weekendSiang = $courtData['tarif_weekend_siang'] ?? $validated['tarif_weekend_siang'];
                $weekendMalam = $courtData['tarif_weekend_malam'] ?? $validated['tarif_weekend_malam'];

                Tarif::create(['lapangan_id' => $lapangan->id, 'jenis_hari' => 'weekday', 'jenis_waktu' => 'siang', 'harga' => $weekdaySiang]);
                Tarif::create(['lapangan_id' => $lapangan->id, 'jenis_hari' => 'weekday', 'jenis_waktu' => 'malam', 'harga' => $weekdayMalam]);
                Tarif::create(['lapangan_id' => $lapangan->id, 'jenis_hari' => 'weekend', 'jenis_waktu' => 'siang', 'harga' => $weekendSiang]);
                Tarif::create(['lapangan_id' => $lapangan->id, 'jenis_hari' => 'weekend', 'jenis_waktu' => 'malam', 'harga' => $weekendMalam]);

                $createdCourtNames[] = $lapangan->nama_court;
            }

            // Catat ke audit_log
            AuditLog::catat(
                Auth::id(),
                'admin',
                'TAMBAH_LAPANGAN',
                "Menambahkan GOR '{$validated['nama_gor']}' ({$gorKode}) dengan " . count($createdCourtNames) . " court (" . implode(', ', $createdCourtNames) . ").",
                $request->ip()
            );

            DB::commit();

            return redirect()->route('admin.lapangan')->with('success', "GOR '{$validated['nama_gor']}' berhasil disimpan bersama " . count($createdCourtNames) . " court!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal menyimpan lapangan: ' . $e->getMessage());
        }
    }

    /**
     * Form Edit GOR & Court.
     */
    public function editLapangan(string $gorKode)
    {
        $courts = Lapangan::with(['jenisLapangan', 'tarif'])->where('gor_kode', $gorKode)->get();
        if ($courts->isEmpty()) {
            return redirect()->route('admin.lapangan')->with('error', 'Data GOR tidak ditemukan.');
        }

        $venue = $courts->first();
        $categories = JenisLapangan::orderBy('nama')->get();
        $selectedCabangOlahraga = is_array($venue->cabang_olahraga) ? $venue->cabang_olahraga : [];
        if (empty($selectedCabangOlahraga)) {
            $selectedCabangOlahraga = $courts->map(fn($c) => $c->jenisLapangan?->nama)->filter()->unique()->values()->all();
        }

        return view('admin.form-lapangan', [
            'isEdit' => true,
            'venue' => $venue,
            'gorKode' => $gorKode,
            'courts' => $courts,
            'categories' => $categories,
            'selectedCabangOlahraga' => $selectedCabangOlahraga,
        ]);
    }

    /**
     * Update GOR, Court, dan Tarif di TiDB.
     */
    public function updateLapangan(Request $request, string $gorKode): RedirectResponse
    {
        $existingCourts = Lapangan::with('tarif')->where('gor_kode', $gorKode)->get();
        if ($existingCourts->isEmpty()) {
            return redirect()->route('admin.lapangan')->with('error', 'Data GOR tidak ditemukan.');
        }

        $validated = $request->validate([
            'nama_gor' => ['required', 'string', 'max:120'],
            'kota' => ['required', 'string', 'max:80'],
            'alamat' => ['required', 'string'],
            'link_maps' => ['nullable', 'string'],
            'deskripsi' => ['nullable', 'string'],
            'aturan_venue' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'fasilitas' => ['nullable', 'array'],
            'custom_fasilitas' => ['nullable', 'string'],
            'jam_buka' => ['nullable', 'required_without:jam_buka_weekday', 'date_format:H:i'],
            'jam_tutup' => ['nullable', 'required_without:jam_tutup_weekday', 'date_format:H:i'],
            'jam_buka_weekday' => ['nullable', 'required_without:jam_buka', 'date_format:H:i'],
            'jam_tutup_weekday' => ['nullable', 'required_without:jam_tutup', 'date_format:H:i'],
            'jam_buka_weekend' => ['nullable', 'date_format:H:i'],
            'jam_tutup_weekend' => ['nullable', 'date_format:H:i'],
            'jam_mulai_lampu' => ['required', 'string'],
            'durasi_menit' => ['required', 'integer', 'min:30', 'max:180'],
            'status' => ['required', 'in:aktif,maintenance,nonaktif'],
            'foto_thumbnail' => ['nullable', 'file', 'image', 'max:5120'],
            'foto_thumbnail_url' => ['nullable', 'string'],
            'foto_gor_galeri' => ['nullable', 'array', 'max:5'],
            'foto_gor_galeri.*' => ['file', 'image', 'max:5120'],
            'foto_gor_galeri_urls' => ['nullable'],
            'cabang_olahraga' => ['nullable', 'array'],
            'cabang_olahraga.*' => ['string', 'max:80'],

            // Pengaturan Tarif Default Venue
            'tarif_weekday_siang' => ['required', 'numeric', 'min:0'],
            'tarif_weekday_malam' => ['required', 'numeric', 'min:0'],
            'tarif_weekend_siang' => ['required', 'numeric', 'min:0'],
            'tarif_weekend_malam' => ['required', 'numeric', 'min:0'],

            // Detail Per Court
            'courts' => ['required', 'array', 'min:1'],
            'courts.*.id' => ['nullable', 'integer'],
            'courts.*.nama_court' => ['required', 'string', 'max:100'],
            'courts.*.jenis_lapangan_id' => ['required', 'exists:jenis_lapangan,id'],
            'courts.*.tipe_area' => ['required', 'in:Indoor,Outdoor'],
            'courts.*.jenis_lantai' => ['nullable', 'string', 'max:80'],
            'courts.*.luas_court' => ['nullable', 'string', 'max:50'],
            'courts.*.status' => ['required', 'in:aktif,maintenance,nonaktif'],
            'courts.*.foto_court' => ['nullable', 'file', 'image', 'max:5120'],
            'courts.*.foto_court_url' => ['nullable', 'string'],
            'courts.*.foto_court_galeri' => ['nullable', 'array', 'max:3'],
            'courts.*.foto_court_galeri.*' => ['file', 'image', 'max:5120'],
            'courts.*.foto_court_galeri_urls' => ['nullable'],
            'courts.*.tarif_weekday_siang' => ['nullable', 'numeric', 'min:0'],
            'courts.*.tarif_weekday_malam' => ['nullable', 'numeric', 'min:0'],
            'courts.*.tarif_weekend_siang' => ['nullable', 'numeric', 'min:0'],
            'courts.*.tarif_weekend_malam' => ['nullable', 'numeric', 'min:0'],
        ]);

        $firstVenue = $existingCourts->first();
        $thumbnailUrl = $firstVenue->foto_thumbnail;
        if ($request->hasFile('foto_thumbnail')) {
            $thumbnailUrl = $this->cloudinaryService->upload($request->file('foto_thumbnail'), 'venues/thumbnails');
        } elseif ($request->filled('foto_thumbnail_url')) {
            $thumbnailUrl = $request->input('foto_thumbnail_url');
        }

        $existingGorPhotos = $firstVenue->daftar_foto_gor ?? [];
        $gorGaleri = $this->processGalleryPhotos($request, 'foto_gor_galeri', 'foto_gor_galeri_urls', $existingGorPhotos, 'venues/gor', 3, 5);
        if (empty($gorGaleri) && $thumbnailUrl) {
            $gorGaleri = [$thumbnailUrl];
        }
        if (count($gorGaleri) < 3) {
            $fallbacks = [
                'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=1200&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1526676037777-05a232554f77?w=800&auto=format&fit=crop&q=80',
            ];
            foreach ($fallbacks as $fb) {
                if (!in_array($fb, $gorGaleri)) {
                    $gorGaleri[] = $fb;
                }
                if (count($gorGaleri) >= 3) break;
            }
        }
        $thumbnailUrl = $gorGaleri[0] ?? $thumbnailUrl;

        $fasilitas = $validated['fasilitas'] ?? [];
        if (!empty($validated['custom_fasilitas'])) {
            $customArr = array_map('trim', explode(',', $validated['custom_fasilitas']));
            $fasilitas = array_unique(array_merge($fasilitas, array_filter($customArr)));
        }

        $weekdayOpen = $validated['jam_buka_weekday'] ?? $validated['jam_buka'];
        $weekdayClose = $validated['jam_tutup_weekday'] ?? $validated['jam_tutup'];
        $weekendOpen = $validated['jam_buka_weekend'] ?? $weekdayOpen;
        $weekendClose = $validated['jam_tutup_weekend'] ?? $weekdayClose;
        if ($weekdayClose <= $weekdayOpen || $weekendClose <= $weekendOpen) {
            return back()->withInput()->withErrors(['jam_tutup_weekday' => 'Jam tutup harus lebih akhir daripada jam buka untuk weekday dan weekend.']);
        }
        $jamBuka = $weekdayOpen . ':00';
        $jamTutup = $weekdayClose . ':00';
        $jamMulaiLampu = strlen($validated['jam_mulai_lampu']) === 5 ? $validated['jam_mulai_lampu'] . ':00' : $validated['jam_mulai_lampu'];

        $cabangOlahraga = $request->input('cabang_olahraga', []);
        if (empty($cabangOlahraga) && !empty($validated['courts'])) {
            $catIds = collect($validated['courts'])->pluck('jenis_lapangan_id')->unique()->all();
            $cabangOlahraga = JenisLapangan::whereIn('id', $catIds)->pluck('nama')->all();
        }

        DB::beginTransaction();
        try {
            $keptCourtIds = [];

            foreach ($validated['courts'] as $index => $courtData) {
                $courtId = $courtData['id'] ?? null;
                $courtModel = $courtId ? Lapangan::find($courtId) : null;

                $courtPhotoUrl = $courtModel?->foto_court ?? ($courtData['foto_court_url'] ?? null);
                if ($request->hasFile("courts.{$index}.foto_court")) {
                    $courtPhotoUrl = $this->cloudinaryService->upload($request->file("courts.{$index}.foto_court"), 'venues/courts');
                }

                $existingCourtPhotos = $courtModel?->daftar_foto_court ?? [];
                $courtGaleri = $this->processGalleryPhotos($request, "courts.{$index}.foto_court_galeri", "courts.{$index}.foto_court_galeri_urls", $existingCourtPhotos, 'venues/courts', 1, 3);
                if (empty($courtGaleri) && $courtPhotoUrl) {
                    $courtGaleri = [$courtPhotoUrl];
                }
                if (empty($courtGaleri)) {
                    $courtGaleri = ['https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800&auto=format&fit=crop&q=80'];
                }
                $courtPhotoUrl = $courtGaleri[0] ?? $courtPhotoUrl;

                $courtPayload = [
                    'gor_kode' => $gorKode,
                    'nama_gor' => $validated['nama_gor'],
                    'nama_court' => $courtData['nama_court'],
                    'jenis_lapangan_id' => $courtData['jenis_lapangan_id'],
                    'kota' => $validated['kota'],
                    'alamat' => $validated['alamat'],
                    'link_maps' => $validated['link_maps'] ?? null,
                    'foto_thumbnail' => $thumbnailUrl,
                    'foto_court' => $courtPhotoUrl,
                    'foto_gor_galeri' => $gorGaleri,
                    'foto_court_galeri' => $courtGaleri,
                    'cabang_olahraga' => $cabangOlahraga,
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'aturan_venue' => $validated['aturan_venue'] ?? null,
                    'catatan' => $validated['catatan'] ?? null,
                    'fasilitas' => $fasilitas,
                    'tipe_area' => $courtData['tipe_area'],
                    'jenis_lantai' => $courtData['jenis_lantai'] ?? null,
                    'luas_court' => $courtData['luas_court'] ?? null,
                    'jam_buka' => $jamBuka,
                    'jam_tutup' => $jamTutup,
                    'jam_buka_weekday' => $jamBuka,
                    'jam_tutup_weekday' => $jamTutup,
                    'jam_buka_weekend' => $weekendOpen . ':00',
                    'jam_tutup_weekend' => $weekendClose . ':00',
                    'jam_mulai_lampu' => $jamMulaiLampu,
                    'durasi_menit' => $validated['durasi_menit'],
                    'status' => $courtData['status'] ?? $validated['status'],
                ];

                if ($courtModel && $courtModel->gor_kode === $gorKode) {
                    $courtModel->update($courtPayload);
                } else {
                    $courtModel = Lapangan::create($courtPayload);
                }

                $keptCourtIds[] = $courtModel->id;

                // Sync 4 slot tarif
                $weekdaySiang = $courtData['tarif_weekday_siang'] ?? $validated['tarif_weekday_siang'];
                $weekdayMalam = $courtData['tarif_weekday_malam'] ?? $validated['tarif_weekday_malam'];
                $weekendSiang = $courtData['tarif_weekend_siang'] ?? $validated['tarif_weekend_siang'];
                $weekendMalam = $courtData['tarif_weekend_malam'] ?? $validated['tarif_weekend_malam'];

                Tarif::updateOrCreate(['lapangan_id' => $courtModel->id, 'jenis_hari' => 'weekday', 'jenis_waktu' => 'siang'], ['harga' => $weekdaySiang]);
                Tarif::updateOrCreate(['lapangan_id' => $courtModel->id, 'jenis_hari' => 'weekday', 'jenis_waktu' => 'malam'], ['harga' => $weekdayMalam]);
                Tarif::updateOrCreate(['lapangan_id' => $courtModel->id, 'jenis_hari' => 'weekend', 'jenis_waktu' => 'siang'], ['harga' => $weekendSiang]);
                Tarif::updateOrCreate(['lapangan_id' => $courtModel->id, 'jenis_hari' => 'weekend', 'jenis_waktu' => 'malam'], ['harga' => $weekendMalam]);
            }

            // Hapus court lama yang dihapus pengguna dari form
            $courtsToDelete = $existingCourts->whereNotIn('id', $keptCourtIds);
            foreach ($courtsToDelete as $delCourt) {
                Booking::where('lapangan_id', $delCourt->id)->delete();
                Tarif::where('lapangan_id', $delCourt->id)->delete();
                $delCourt->delete();
            }

            AuditLog::catat(
                Auth::id(),
                'admin',
                'UBAH_LAPANGAN',
                "Memperbarui data GOR '{$validated['nama_gor']}' ({$gorKode}) dengan total " . count($keptCourtIds) . " court.",
                $request->ip()
            );

            DB::commit();

            return redirect()->route('admin.lapangan')->with('success', "Data GOR '{$validated['nama_gor']}' berhasil diperbarui!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal memperbarui lapangan: ' . $e->getMessage());
        }
    }

    /**
     * Hapus GOR beserta seluruh court & tarif terkait.
     */
    public function destroyLapangan(Request $request, string $gorKode): RedirectResponse
    {
        $courts = Lapangan::where('gor_kode', $gorKode)->get();
        if ($courts->isEmpty()) {
            return back()->with('error', 'Data GOR tidak ditemukan.');
        }

        $namaGor = $courts->first()->nama_gor;
        $totalCourts = $courts->count();

        DB::beginTransaction();
        try {
            $courtIds = $courts->pluck('id');
            Tarif::whereIn('lapangan_id', $courtIds)->delete();
            Booking::whereIn('lapangan_id', $courtIds)->delete();
            Lapangan::whereIn('id', $courtIds)->delete();

            // Cascade cleanup: hapus akun petugas yang terikat khusus pada GOR ini
            User::where('role', User::ROLE_PETUGAS)->where('gor_kode', $gorKode)->delete();

            AuditLog::catat(
                Auth::id(),
                'admin',
                'HAPUS_LAPANGAN',
                "Menghapus GOR '{$namaGor}' ({$gorKode}) beserta {$totalCourts} court dan tarifnya.",
                $request->ip()
            );

            DB::commit();

            return redirect()->route('admin.lapangan')->with('success', "GOR '{$namaGor}' ({$gorKode}) berhasil dihapus dari sistem.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus GOR: ' . $e->getMessage());
        }
    }

    /**
     * Hapus Masal GOR / Venue Terpilih.
     */
    public function destroyMassalLapangan(Request $request): RedirectResponse
    {
        $gorKodes = $request->input('selected_gor_kodes', []);
        if (empty($gorKodes)) {
            return back()->with('warning', 'Tidak ada venue yang dipilih.');
        }

        DB::beginTransaction();
        try {
            $courts = Lapangan::whereIn('gor_kode', $gorKodes)->get();
            $courtIds = $courts->pluck('id');
            Tarif::whereIn('lapangan_id', $courtIds)->delete();
            Booking::whereIn('lapangan_id', $courtIds)->delete();
            Lapangan::whereIn('id', $courtIds)->delete();

            // Cascade cleanup: hapus akun petugas yang terikat khusus pada GOR-GOR ini
            User::where('role', User::ROLE_PETUGAS)->whereIn('gor_kode', $gorKodes)->delete();

            $totalVenues = count($gorKodes);
            $totalCourts = $courts->count();

            AuditLog::catat(
                Auth::id(),
                'admin',
                'HAPUS_MASSAL_LAPANGAN',
                "Menghapus {$totalVenues} GOR/venue (" . implode(', ', $gorKodes) . ") beserta {$totalCourts} court secara massal.",
                $request->ip()
            );

            DB::commit();

            return redirect()->route('admin.lapangan')->with('success', "{$totalVenues} venue/GOR berhasil dihapus.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus venue: ' . $e->getMessage());
        }
    }

    // =========================================================
    // 2. MODUL PENGGUNA (Garés Admin — Pengguna.png)
    // =========================================================

    /**
     * Halaman Manajemen Pengguna (Split Petugas per GOR, Penyewa, Admin).
     */
    public function pengguna(Request $request)
    {
        $cari = trim($request->query('cari', ''));
        $selectedGorKode = $request->query('gor_kode');

        // Daftar seluruh GOR untuk kolom kiri petugas
        $gorList = Lapangan::select('gor_kode', 'nama_gor', 'kota')
            ->distinct()
            ->get();

        // Hitung jumlah petugas per GOR
        $petugasCounts = User::where('role', User::ROLE_PETUGAS)
            ->whereNotNull('gor_kode')
            ->select('gor_kode', DB::raw('count(*) as total'))
            ->groupBy('gor_kode')
            ->pluck('total', 'gor_kode');

        // Tentukan GOR terpilih (default ke GOR pertama jika ada)
        if (empty($selectedGorKode) && $gorList->isNotEmpty()) {
            $selectedGorKode = $gorList->first()->gor_kode;
        }

        // Query Petugas GOR terpilih
        $petugasGorQuery = User::where('role', User::ROLE_PETUGAS);
        if (!empty($selectedGorKode)) {
            $petugasGorQuery->where('gor_kode', $selectedGorKode);
        }
        if (!empty($cari)) {
            $petugasGorQuery->where(function ($q) use ($cari) {
                $q->where('nama', 'like', "%{$cari}%")
                  ->orWhere('username', 'like', "%{$cari}%")
                  ->orWhere('email', 'like', "%{$cari}%");
            });
        }
        $petugasList = $petugasGorQuery->latest('id')->get();

        // Query Penyewa
        $penyewaQuery = User::where('role', User::ROLE_PENYEWA);
        if (!empty($cari)) {
            $penyewaQuery->where(function ($q) use ($cari) {
                $q->where('nama', 'like', "%{$cari}%")
                  ->orWhere('username', 'like', "%{$cari}%")
                  ->orWhere('email', 'like', "%{$cari}%")
                  ->orWhere('no_hp', 'like', "%{$cari}%");
            });
        }
        $penyewaList = $penyewaQuery->latest('id')->paginate(10, ['*'], 'penyewa_page')->withQueryString();

        // Query Admin
        $adminQuery = User::where('role', User::ROLE_ADMIN);
        if (!empty($cari)) {
            $adminQuery->where(function ($q) use ($cari) {
                $q->where('nama', 'like', "%{$cari}%")
                  ->orWhere('username', 'like', "%{$cari}%")
                  ->orWhere('email', 'like', "%{$cari}%");
            });
        }
        $adminList = $adminQuery->latest('id')->get();

        $selectedGorModel = $gorList->firstWhere('gor_kode', $selectedGorKode);

        return view('admin.pengguna', compact(
            'gorList',
            'petugasCounts',
            'selectedGorKode',
            'selectedGorModel',
            'petugasList',
            'penyewaList',
            'adminList',
            'cari'
        ));
    }

    /**
     * Tambah pengguna baru (Admin, Petugas GOR, atau Penyewa).
     */
    public function storePengguna(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'role' => ['required', 'in:admin,petugas,penyewa'],
            'gor_kode' => ['required_if:role,petugas', 'nullable', 'string', 'max:50', 'exists:lapangan,gor_kode'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, strip, dan garis bawah.',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'role.required' => 'Pilih peran pengguna.',
            'gor_kode.required_if' => 'Pilih GOR / venue untuk akun petugas.',
            'gor_kode.exists' => 'GOR / venue yang dipilih tidak ditemukan.',
        ]);

        $normalizedEmail = strtolower(trim($validated['email']));
        $normalizedUsername = strtolower(trim($validated['username']));
        $assignedGorKode = null;

        if ($validated['role'] === User::ROLE_PETUGAS) {
            $assignedGorKode = $validated['gor_kode'];
        }

        $user = User::create([
            'nama' => trim($validated['nama']),
            'username' => $normalizedUsername,
            'email' => $normalizedEmail,
            'password' => Hash::make($validated['password']),
            'no_hp' => !empty($validated['no_hp']) ? trim($validated['no_hp']) : null,
            'role' => $validated['role'],
            'gor_kode' => $assignedGorKode,
            'email_verified_at' => now(),
        ]);

        AuditLog::catat(
            Auth::id(),
            'admin',
            'TAMBAH_PENGGUNA',
            "Menambahkan pengguna baru: {$user->nama} (@{$user->username}, role: {$user->role})" . ($user->gor_kode ? " terikat {$user->gor_kode}" : ""),
            $request->ip()
        );

        return back()->with('success', "Pengguna {$user->nama} ({$user->role}) berhasil ditambahkan!");
    }

    /**
     * Perbarui data pengguna dan role akun.
     */
    public function updatePengguna(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z0-9._-]+$/', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'email', 'max:120', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'role' => ['required', 'in:admin,petugas,penyewa'],
            'gor_kode' => ['nullable', 'string', 'max:50'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, strip, dan garis bawah.',
            'email.unique' => 'Email ini sudah terdaftar untuk akun lain.',
            'role.required' => 'Pilih peran pengguna.',
        ]);

        $normalizedEmail = strtolower(trim($validated['email']));
        $normalizedUsername = strtolower(trim($validated['username']));
        $oldRole = $user->role;
        $newRole = $validated['role'];

        // Jika mengubah role diri sendiri dari admin ke peran lain, pastikan masih ada admin lain
        if ($user->id === Auth::id() && $newRole !== User::ROLE_ADMIN) {
            $otherAdminCount = User::where('role', User::ROLE_ADMIN)->where('id', '!=', $user->id)->count();
            if ($otherAdminCount === 0) {
                return back()->withInput()->withErrors(['role' => 'Tidak dapat mengubah role akun ini karena sistem membutuhkan minimal satu Administrator aktif.']);
            }
        }

        // Jika role diubah menjadi petugas, cari fallback GOR jika input kosong namun data GOR tersedia
        $assignedGorKode = null;
        if ($newRole === User::ROLE_PETUGAS) {
            if (!empty($validated['gor_kode'])) {
                $assignedGorKode = $validated['gor_kode'];
            } else {
                $firstGor = Lapangan::whereNotNull('gor_kode')->first();
                $assignedGorKode = $firstGor?->gor_kode;
            }
        }

        $payload = [
            'nama' => trim($validated['nama']),
            'username' => $normalizedUsername,
            'email' => $normalizedEmail,
            'no_hp' => !empty($validated['no_hp']) ? trim($validated['no_hp']) : null,
            'role' => $newRole,
            'gor_kode' => $assignedGorKode,
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        $roleNote = ($oldRole !== $newRole) 
            ? " (Perubahan role: '{$oldRole}' -> '{$newRole}')" 
            : "";

        AuditLog::catat(
            Auth::id(),
            'admin',
            ($oldRole !== $newRole) ? 'UBAH_ROLE_PENGGUNA' : 'UPDATE_PENGGUNA',
            "Memperbarui data pengguna {$user->nama} (@{$user->username}, role: {$user->role}){$roleNote}." . ($user->gor_kode ? " GOR: {$user->gor_kode}" : ""),
            $request->ip()
        );

        return back()->with('success', "Data pengguna {$user->nama} berhasil diperbarui (Role: " . ucfirst($user->role) . ")!");
    }

    /**
     * Hapus akun pengguna secara aman.
     */
    public function destroyPengguna(Request $request, User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun admin yang sedang Anda gunakan.');
        }

        $nama = $user->nama;
        $username = $user->username;
        $role = $user->role;

        $user->delete();

        AuditLog::catat(
            Auth::id(),
            'admin',
            'HAPUS_PENGGUNA',
            "Menghapus pengguna {$nama} (@{$username}, role: {$role}).",
            $request->ip()
        );

        return back()->with('success', "Akun pengguna {$nama} (@{$username}) berhasil dihapus.");
    }

    /**
     * Hapus Masal Pengguna Terpilih.
     */
    public function destroyMassalPengguna(Request $request): RedirectResponse
    {
        $userIds = $request->input('selected_user_ids', []);
        if (empty($userIds)) {
            return back()->with('warning', 'Tidak ada pengguna yang dipilih.');
        }

        // Jangan hapus diri sendiri (admin yang sedang aktif)
        $validIds = array_diff($userIds, [Auth::id()]);
        if (empty($validIds)) {
            return back()->with('error', 'Tidak dapat menghapus akun admin yang sedang Anda gunakan.');
        }

        $users = User::whereIn('id', $validIds)->get();
        $count = $users->count();

        User::whereIn('id', $validIds)->delete();

        AuditLog::catat(
            Auth::id(),
            'admin',
            'HAPUS_MASSAL_PENGGUNA',
            "Menghapus {$count} pengguna terpilih secara massal (ID: " . implode(', ', $validIds) . ").",
            $request->ip()
        );

        return back()->with('success', "{$count} pengguna berhasil dihapus.");
    }

    // =========================================================
    // 3. MODUL REKAP PENDAPATAN (Garés Admin — Rekap Pendapatan.jpg)
    // =========================================================

    /**
     * Halaman Rekap Pendapatan & Analitik (Tren Area Chart, Filter Tahunan/Bulanan, Tabel Rincian).
     */
    public function rekap(Request $request)
    {
        $periode = $request->query('periode', 'tahunan'); // 'tahunan' atau 'bulanan'
        $tahun = (int) $request->query('tahun', date('Y'));
        $bulan = (int) $request->query('bulan', date('n'));
        $tahunAwal = (int) $request->query('tahun_awal', date('Y') - 3);
        $tahunAkhir = (int) $request->query('tahun_akhir', date('Y'));

        if ($tahunAwal > $tahunAkhir) {
            $temp = $tahunAwal;
            $tahunAwal = $tahunAkhir;
            $tahunAkhir = $temp;
        }

        // Data transaksi lunas
        $baseQuery = Booking::with('lapangan')
            ->where('status_bayar', Booking::STATUS_BAYAR_LUNAS);

        if ($periode === 'bulanan') {
            $baseQuery->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
        } else {
            $baseQuery->whereYear('tanggal', '>=', $tahunAwal)
                      ->whereYear('tanggal', '<=', $tahunAkhir);
        }

        $bookings = $baseQuery->get();

        $totalPendapatan = $bookings->sum('total_harga');
        $totalTransaksi = $bookings->count();
        $totalDurasiJam = $bookings->sum(function ($b) {
            return Carbon::parse($b->jam_selesai)->diffInHours(Carbon::parse($b->jam_mulai)) ?: 1;
        });

        // Susun data Tren Pendapatan untuk Grafik
        $chartLabels = [];
        $chartValues = [];

        if ($periode === 'bulanan') {
            // Harian dalam bulan tersebut
            $daysInMonth = Carbon::create($tahun, $bulan)->daysInMonth;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $chartLabels[] = (string) $d;
                $dateStr = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                $dailyTotal = $bookings->where('tanggal', $dateStr)->sum('total_harga');
                $chartValues[] = (float) $dailyTotal;
            }
        } else {
            // Tahunan dalam rentang tahunAwal s.d. tahunAkhir
            for ($y = $tahunAwal; $y <= $tahunAkhir; $y++) {
                $chartLabels[] = (string) $y;
                $yearlyTotal = $bookings->filter(function ($b) use ($y) {
                    return Carbon::parse($b->tanggal)->year === $y;
                })->sum('total_harga');
                $chartValues[] = (float) $yearlyTotal;
            }
        }

        // Rincian tabel per GOR & Court
        $courtBreakdown = [];
        $allCourts = Lapangan::all();

        foreach ($allCourts as $c) {
            $courtBookings = $bookings->where('lapangan_id', $c->id);
            $courtTotal = $courtBookings->sum('total_harga');
            $courtCount = $courtBookings->count();
            $courtHours = $courtBookings->sum(function ($b) {
                return Carbon::parse($b->jam_selesai)->diffInHours(Carbon::parse($b->jam_mulai)) ?: 1;
            });

            $courtBreakdown[] = (object) [
                'nama_gor' => $c->nama_gor,
                'nama_court' => $c->nama_court,
                'gor_kode' => $c->gor_kode,
                'total_booking' => $courtCount,
                'total_jam' => $courtHours,
                'total_pendapatan' => $courtTotal,
            ];
        }

        // Sortir rincian berdasarkan pendapatan tertinggi
        usort($courtBreakdown, fn($a, $b) => $b->total_pendapatan <=> $a->total_pendapatan);

        // Opsi pilihan tahun (rentang tahun)
        $availableYears = range(date('Y') + 1, date('Y') - 5);

        return view('admin.rekap', compact(
            'periode',
            'tahun',
            'bulan',
            'tahunAwal',
            'tahunAkhir',
            'totalPendapatan',
            'totalTransaksi',
            'totalDurasiJam',
            'chartLabels',
            'chartValues',
            'courtBreakdown',
            'availableYears'
        ));
    }

    /**
     * Ekspor Laporan Rekap Pendapatan ke Dokumen PDF Resmi Garés.
     */
    public function eksporPdf(Request $request): Response
    {
        $periode = $request->query('periode', 'tahunan');
        $tahun = (int) $request->query('tahun', date('Y'));
        $bulan = (int) $request->query('bulan', date('n'));
        $tahunAwal = (int) $request->query('tahun_awal', date('Y') - 3);
        $tahunAkhir = (int) $request->query('tahun_akhir', date('Y'));

        if ($tahunAwal > $tahunAkhir) {
            $temp = $tahunAwal;
            $tahunAwal = $tahunAkhir;
            $tahunAkhir = $temp;
        }

        $query = Booking::with('lapangan')->where('status_bayar', Booking::STATUS_BAYAR_LUNAS);
        if ($periode === 'bulanan') {
            $query->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
            $periodeText = Carbon::create($tahun, $bulan)->locale('id')->isoFormat('MMMM Y');
        } else {
            $query->whereYear('tanggal', '>=', $tahunAwal)->whereYear('tanggal', '<=', $tahunAkhir);
            $periodeText = $tahunAwal === $tahunAkhir ? "Tahun {$tahunAwal}" : "Tahun {$tahunAwal} – {$tahunAkhir}";
        }
        $bookings = $query->get();

        $totalPendapatan = $bookings->sum('total_harga');
        $totalTransaksi = $bookings->count();

        $courtBreakdown = [];
        foreach (Lapangan::all() as $c) {
            $courtBookings = $bookings->where('lapangan_id', $c->id);
            $courtBreakdown[] = (object) [
                'nama_gor' => $c->nama_gor,
                'nama_court' => $c->nama_court,
                'total_booking' => $courtBookings->count(),
                'total_pendapatan' => $courtBookings->sum('total_harga'),
            ];
        }
        usort($courtBreakdown, fn($a, $b) => $b->total_pendapatan <=> $a->total_pendapatan);

        $pdf = Pdf::loadView('admin.rekap-pdf', compact('courtBreakdown', 'totalPendapatan', 'totalTransaksi', 'periodeText'));

        AuditLog::catat(
            Auth::id(),
            'admin',
            'EKSPOR_REKAP_PDF',
            "Mengekspor laporan rekap pendapatan ({$periodeText}) ke format PDF.",
            $request->ip()
        );

        return $pdf->download("Rekap_Pendapatan_Gares_{$tahunAwal}_{$tahunAkhir}.pdf");
    }

    /**
     * Ekspor Laporan Rekap Pendapatan ke File CSV / Excel.
     */
    public function eksporExcel(Request $request): StreamedResponse
    {
        $periode = $request->query('periode', 'tahunan');
        $tahun = (int) $request->query('tahun', date('Y'));
        $bulan = (int) $request->query('bulan', date('n'));
        $tahunAwal = (int) $request->query('tahun_awal', date('Y') - 3);
        $tahunAkhir = (int) $request->query('tahun_akhir', date('Y'));

        if ($tahunAwal > $tahunAkhir) {
            $temp = $tahunAwal;
            $tahunAwal = $tahunAkhir;
            $tahunAkhir = $temp;
        }

        $query = Booking::with('lapangan')->where('status_bayar', Booking::STATUS_BAYAR_LUNAS);
        if ($periode === 'bulanan') {
            $query->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
            $periodeText = Carbon::create($tahun, $bulan)->locale('id')->isoFormat('MMMM Y');
        } else {
            $query->whereYear('tanggal', '>=', $tahunAwal)->whereYear('tanggal', '<=', $tahunAkhir);
            $periodeText = $tahunAwal === $tahunAkhir ? "Tahun {$tahunAwal}" : "Tahun {$tahunAwal} – {$tahunAkhir}";
        }
        $bookings = $query->get();

        $fileName = "Rekap_Pendapatan_Gares_{$tahunAwal}_{$tahunAkhir}.csv";

        AuditLog::catat(
            Auth::id(),
            'admin',
            'EKSPOR_REKAP_EXCEL',
            "Mengekspor laporan rekap pendapatan ({$periodeText}) ke format Excel/CSV.",
            $request->ip()
        );

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($bookings, $periodeText) {
            $output = fopen('php://output', 'w');
            // Tulis BOM UTF-8 agar karakter terbaca rapi di Microsoft Excel
            fputs($output, "\xEF\xBB\xBF");

            // Header Dokumen
            fputcsv($output, ['REKAPITULASI PENDAPATAN GARÉS SPORT MANAGEMENT']);
            fputcsv($output, ['Periode', $periodeText]);
            fputcsv($output, ['Tanggal Unduh', date('d/m/Y H:i:s')]);
            fputcsv($output, []);

            // Baris Judul Kolom
            fputcsv($output, ['No', 'Kode Booking', 'Nama GOR / Venue', 'Court', 'Nama Pemesan', 'Tanggal Sesi', 'Jam Sesi', 'Metode Bayar', 'Total Tarif (Rp)']);

            $no = 1;
            $grandTotal = 0;
            foreach ($bookings as $b) {
                $court = $b->lapangan;
                $total = (float) $b->total_harga;
                $grandTotal += $total;

                fputcsv($output, [
                    $no++,
                    $b->kode_booking,
                    $court->nama_gor ?? '-',
                    $court->nama_court ?? '-',
                    $b->nama_pemesan,
                    $b->tanggal,
                    substr($b->jam_mulai, 0, 5) . ' - ' . substr($b->jam_selesai, 0, 5),
                    $b->metode_pembayaran ?? 'Online',
                    $total,
                ]);
            }

            fputcsv($output, []);
            fputcsv($output, ['', '', '', '', '', '', '', 'TOTAL KESELURUHAN', $grandTotal]);

            fclose($output);
        }, 200, $headers);
    }

    // =========================================================
    // 4. MODUL AUDIT LOG (Garés Admin — Audit Log.png)
    // =========================================================

    /**
     * Halaman Audit Log Sistem (Pencarian, Filter Role, Filter Tanggal, Sorting, Paginasi Wajib).
     */
    public function audit(Request $request)
    {
        $cari = trim($request->query('cari', ''));
        $roleFilter = $request->query('role', 'semua');
        $tanggalFilter = $request->query('tanggal');
        $urutan = $request->query('urutan', 'terbaru'); // 'terbaru' atau 'terlama'

        $query = AuditLog::with('user');

        if (!empty($cari)) {
            $query->where(function ($q) use ($cari) {
                $q->where('keterangan', 'like', "%{$cari}%")
                  ->orWhere('aksi', 'like', "%{$cari}%")
                  ->orWhere('ip_address', 'like', "%{$cari}%")
                  ->orWhereHas('user', function ($uq) use ($cari) {
                      $uq->where('nama', 'like', "%{$cari}%")
                         ->orWhere('username', 'like', "%{$cari}%");
                  });
            });
        }

        if ($roleFilter !== 'semua' && !empty($roleFilter)) {
            $query->where('role', $roleFilter);
        }

        if (!empty($tanggalFilter)) {
            $query->whereDate('created_at', $tanggalFilter);
        }

        if ($urutan === 'terlama') {
            $query->oldest('id');
        } else {
            $query->latest('id');
        }

        // Wajib menggunakan LIMIT / pagination sesuai aturan keras AGENTS.md
        $logs = $query->paginate(20)->withQueryString();

        return view('admin.audit', compact('logs', 'cari', 'roleFilter', 'tanggalFilter', 'urutan'));
    }

    /**
     * Hapus Masal Audit Log Terpilih.
     */
    public function destroyMassalAudit(Request $request): RedirectResponse
    {
        $logIds = $request->input('selected_log_ids', []);
        if (empty($logIds)) {
            return back()->with('warning', 'Tidak ada log yang dipilih.');
        }

        $count = count($logIds);
        AuditLog::whereIn('id', $logIds)->delete();

        AuditLog::catat(
            Auth::id(),
            'admin',
            'HAPUS_MASSAL_AUDIT',
            "Menghapus {$count} entri audit log terpilih secara massal.",
            $request->ip()
        );

        return back()->with('success', "{$count} catatan audit log berhasil dihapus.");
    }

    /**
     * Helper untuk memproses galeri foto (upload file baru & mempertahankan URL existing).
     */
    protected function processGalleryPhotos(Request $request, string $fileInputName, string $urlInputName, array $existing = [], string $folder = 'venues/galeri', int $min = 3, int $max = 5): array
    {
        $photos = [];

        // 1. Ambil URL existing yang dikirim via input
        $inputUrls = $request->input($urlInputName, []);
        if (is_string($inputUrls)) {
            $inputUrls = array_filter(array_map('trim', explode(',', $inputUrls)));
        }
        if (is_array($inputUrls)) {
            foreach ($inputUrls as $u) {
                if (!empty($u) && is_string($u) && !in_array($u, $photos)) {
                    $photos[] = trim($u);
                }
            }
        }

        // 2. Upload file baru jika ada
        if ($request->hasFile($fileInputName)) {
            $files = $request->file($fileInputName);
            if (!is_array($files)) {
                $files = [$files];
            }
            foreach ($files as $file) {
                if ($file && count($photos) < $max) {
                    $url = $this->cloudinaryService->upload($file, $folder);
                    if ($url) {
                        $photos[] = $url;
                    }
                }
            }
        }

        // 3. Fallback jika kosong, ambil dari existing model
        if (empty($photos) && !empty($existing)) {
            $photos = $existing;
        }

        $photos = array_values(array_unique($photos));
        if (count($photos) > $max) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $fileInputName => "Maksimal {$max} foto untuk galeri ini.",
            ]);
        }

        return $photos;
    }
}
