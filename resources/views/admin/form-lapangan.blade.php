@extends('layouts.admin')

@section('title', ($isEdit ? 'Edit GOR & Court' : 'Tambah Lapangan & Court') . ' — Admin Garés')
@section('page_title', $isEdit ? 'Edit Lapangan & Court' : 'Tambah Lapangan & Court Baru')
@section('page_subtitle', 'Pengaturan informasi utama venue, durasi & tarif sesi, serta spesifikasi detail court.')

@section('content')
<div class="space-y-6 pb-12">

    <!-- Back Button & Page Header -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.lapangan') }}" class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-slate-500 hover:text-[#2C99D6] transition-colors">
            <i class="ri-arrow-left-line text-base"></i>
            <span>Kembali ke Daftar Lapangan & Tarif</span>
        </a>

        @if($isEdit)
            <span class="font-mono text-xs font-bold text-slate-400 bg-slate-100 px-3 py-1 rounded-full">
                {{ $gorKode }}
            </span>
        @endif
    </div>

    <form id="venue-form" method="POST"
          action="{{ $isEdit ? route('admin.lapangan.update', $gorKode) : route('admin.lapangan.store') }}"
          enctype="multipart/form-data" class="space-y-8">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <!-- ========================================================= -->
        <!-- BAGIAN 1: INFORMASI UTAMA GOR / LAPANGAN                 -->
        <!-- ========================================================= -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs space-y-6">
            <div class="border-b border-slate-100 pb-4 flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#2C99D6]">Bagian 1 dari 3</span>
                    <h2 class="text-lg font-bold text-slate-900 mt-0.5">Informasi Utama GOR / Lapangan</h2>
                </div>
                <div class="w-10 h-10 rounded-2xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-xl">
                    <i class="ri-building-line"></i>
                </div>
            </div>

            <!-- Upload Galeri Foto GOR (Min 3, Max 5 Foto) -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-bold text-slate-700">
                        Foto Galeri GOR / Venue <span class="text-[#EB2F33]">*</span>
                        <span class="font-normal text-slate-400 ml-1">(Minimal 3, Maksimal 5 Foto)</span>
                    </label>
                    <span id="gor-photos-counter" class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 font-mono">
                        0 / 5 Foto
                    </span>
                </div>

                <input type="hidden" id="gor-galeri-urls" name="foto_gor_galeri_urls" value="{{ old('foto_gor_galeri_urls', implode(',', $venue?->daftar_foto_gor ?? [])) }}">
                <input type="hidden" id="thumb-url-input" name="foto_thumbnail_url" value="{{ old('foto_thumbnail_url', $venue?->foto_thumbnail) }}">

                <div class="flex flex-col md:flex-row items-start gap-4">
                    <!-- Thumbnail Strip di Kiri dengan Ikon Hapus (x) -->
                    <div id="gor-thumbnails-strip" class="flex flex-wrap items-center gap-3 shrink-0">
                        <!-- Di-render dinamis via JavaScript renderGorThumbnails() -->
                    </div>

                    <!-- Dropzone Ringkas GOR -->
                    <div id="gor-dropzone"
                         onclick="triggerGorFileInput()"
                         class="flex-1 w-full border-2 border-dashed border-slate-200 hover:border-[#2C99D6] rounded-2xl p-5 text-center cursor-pointer transition-all bg-slate-50/50 hover:bg-sky-50/30 group">
                        <input type="file" id="gor-file-input" name="foto_gor_galeri[]" accept="image/*" multiple class="sr-only" onchange="handleGorFilesSelect(this)">

                        <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-[#2C99D6] flex items-center justify-center text-xl mx-auto shadow-2xs group-hover:scale-105 transition-transform">
                            <i class="ri-upload-cloud-2-line"></i>
                        </div>
                        <p class="text-xs font-bold text-slate-700 mt-2" id="gor-dropzone-label">
                            Pilih atau <span class="text-[#2C99D6]">Drag & Drop</span> foto GOR
                        </p>
                        <p class="text-[11px] text-slate-400 mt-0.5" id="gor-dropzone-sub">Format JPG, PNG, WEBP maks 5MB (Maks 5 foto)</p>
                    </div>
                </div>
            </div>

            <!-- Nama GOR, Kode GOR, dan Status -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama GOR / Venue <span class="text-[#EB2F33]">*</span></label>
                    <input type="text" name="nama_gor" value="{{ old('nama_gor', $venue?->nama_gor) }}" required placeholder="Contoh: GOR Bulungan Arena"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kode GOR (ID Unik)</label>
                    <input type="text" name="gor_kode" value="{{ old('gor_kode', $venue?->gor_kode) }}" {{ $isEdit ? 'readonly' : '' }} placeholder="Otomatis atau contoh: GOR-BLG"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-mono text-xs sm:text-sm font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Status Venue <span class="text-[#EB2F33]">*</span></label>
                    <select name="status" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all cursor-pointer">
                        <option value="aktif" {{ old('status', $venue?->status) === 'aktif' ? 'selected' : '' }}>Aktif (Siap Menerima Booking)</option>
                        <option value="maintenance" {{ old('status', $venue?->status) === 'maintenance' ? 'selected' : '' }}>Maintenance (Dalam Perawatan)</option>
                        <option value="nonaktif" {{ old('status', $venue?->status) === 'nonaktif' ? 'selected' : '' }}>Nonaktif (Tutup Sementara)</option>
                    </select>
                </div>
            </div>

            <!-- Cabang Olahraga Tersedia di GOR (Multi-Select Chips) -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Cabang Olahraga yang Tersedia di Venue <span class="text-[#EB2F33]">*</span>
                    <span class="font-normal text-slate-400 ml-1">(Pilih satu atau lebih cabang olahraga yang disediakan GOR ini)</span>
                </label>
                <div class="flex flex-wrap gap-2.5 pt-1">
                    @foreach($categories as $cat)
                        @php
                            $isSelected = in_array($cat->nama, old('cabang_olahraga', $selectedCabangOlahraga ?? []));
                        @endphp
                        <label class="cursor-pointer select-none">
                            <input type="checkbox" name="cabang_olahraga[]" value="{{ $cat->nama }}" {{ $isSelected ? 'checked' : '' }} class="sr-only peer">
                            <div class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-600 peer-checked:border-[#2C99D6] peer-checked:bg-sky-50 peer-checked:text-[#0F5B85] peer-checked:shadow-2xs transition-all flex items-center gap-1.5 hover:border-slate-300">
                                <i class="ri-check-line text-sm hidden peer-checked:inline-block text-[#2C99D6]"></i>
                                <span>{{ $cat->nama }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Kota, Alamat & Link Maps -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kota <span class="text-[#EB2F33]">*</span></label>
                    <input type="text" name="kota" value="{{ old('kota', $venue?->kota) }}" required placeholder="Contoh: Jakarta Selatan"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tautan Google Maps</label>
                    <input type="url" name="link_maps" value="{{ old('link_maps', $venue?->link_maps) }}" placeholder="https://maps.app.goo.gl/..."
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Lengkap <span class="text-[#EB2F33]">*</span></label>
                <textarea name="alamat" rows="2" required placeholder="Jl. Bulungan No. 1, Kramat Pela, Kebayoran Baru, Jakarta Selatan"
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 transition-all">{{ old('alamat', $venue?->alamat) }}</textarea>
            </div>

            <!-- Jam Operasional & Jam Lampu -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Jam Buka Weekday (Senin–Jumat) <span class="text-[#EB2F33]">*</span></label>
                    <input type="time" name="jam_buka_weekday" value="{{ old('jam_buka_weekday', $venue ? substr($venue->jam_buka_weekday ?? $venue->jam_buka, 0, 5) : '08:00') }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Jam Tutup Weekday <span class="text-[#EB2F33]">*</span></label>
                    <input type="time" name="jam_tutup_weekday" value="{{ old('jam_tutup_weekday', $venue ? substr($venue->jam_tutup_weekday ?? $venue->jam_tutup, 0, 5) : '22:00') }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Jam Buka Weekend (Sabtu–Minggu) <span class="text-[#EB2F33]">*</span></label>
                    <input type="time" name="jam_buka_weekend" value="{{ old('jam_buka_weekend', $venue ? substr($venue->jam_buka_weekend ?? $venue->jam_buka, 0, 5) : '08:00') }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Jam Tutup Weekend <span class="text-[#EB2F33]">*</span></label>
                    <input type="time" name="jam_tutup_weekend" value="{{ old('jam_tutup_weekend', $venue ? substr($venue->jam_tutup_weekend ?? $venue->jam_tutup, 0, 5) : '22:00') }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Jam Mulai Lampu (Sesi Malam) <span class="text-[#EB2F33]">*</span></label>
                    <input type="time" name="jam_mulai_lampu" value="{{ old('jam_mulai_lampu', $venue ? substr($venue->jam_mulai_lampu, 0, 5) : '17:00') }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">
                </div>
            </div>

            <!-- Deskripsi, Aturan & Catatan Venue -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Deskripsi Venue</label>
                    <textarea name="deskripsi" rows="3" placeholder="Fasilitas olahraga terpadu dengan standar internasional..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">{{ old('deskripsi', $venue?->deskripsi) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Aturan Venue</label>
                    <textarea name="aturan_venue" rows="3" placeholder="Wajib bersepatu karet non-marking, dilarang merokok..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">{{ old('aturan_venue', $venue?->aturan_venue) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Catatan Pengelola (Tampil di Sisi Penyewa)</label>
                    <textarea name="catatan" rows="3" placeholder="Harap hadir 10 menit sebelum sesi dimulai. Tersedia raket sewa di kasir."
                              class="w-full px-4 py-2.5 rounded-xl border border-amber-200 bg-amber-50/40 text-xs sm:text-sm text-amber-950 placeholder-amber-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">{{ old('catatan', $venue?->catatan) }}</textarea>
                </div>
            </div>

            <!-- Fasilitas Venue (+ Tambah Fasilitas Baru) -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-2">Fasilitas Venue</label>
                @php
                    $defaultFasilitas = [
                        'Parkir Luas',
                        'Toilet & Ruang Ganti',
                        'Musholla',
                        'Kantin / Kafe',
                        'WiFi Gratis',
                        'Tribun Penonton',
                        'AC / Exhaust Fan',
                        'Loker Penyimpanan',
                        'Shower Air Hangat',
                    ];
                    $currentFasilitas = $venue?->fasilitas ?? [];
                @endphp
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5" id="fasilitas-checkbox-grid">
                    @foreach($defaultFasilitas as $fas)
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs font-medium text-slate-700">
                            <input type="checkbox" name="fasilitas[]" value="{{ $fas }}"
                                   {{ in_array($fas, $currentFasilitas) ? 'checked' : '' }}
                                   class="rounded text-[#2C99D6] focus:ring-[#2C99D6]">
                            <span>{{ $fas }}</span>
                        </label>
                    @endforeach
                </div>

                <!-- Tambah Custom Fasilitas -->
                <div class="mt-3 flex items-center gap-2 max-w-md">
                    <input type="text" id="custom-fasilitas-input" placeholder="Tambah fasilitas lain (contoh: Sound System)..."
                           class="flex-1 px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6]">
                    <button type="button" onclick="addCustomFasilitas()"
                            class="px-4 py-2 rounded-xl bg-sky-50 text-[#2C99D6] hover:bg-sky-100 font-bold text-xs transition-colors shrink-0">
                        + Tambah
                    </button>
                </div>
                <input type="hidden" name="custom_fasilitas" id="custom-fasilitas-hidden">
                <div id="custom-fasilitas-tags" class="flex flex-wrap gap-1.5 mt-2"></div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- BAGIAN 2: PENGATURAN SESI & TARIF PER SESI                -->
        <!-- ========================================================= -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs space-y-6">
            <div class="border-b border-slate-100 pb-4 flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#2C99D6]">Bagian 2 dari 3</span>
                    <h2 class="text-lg font-bold text-slate-900 mt-0.5">Pengaturan Sesi & Tarif Per Sesi (Default Venue)</h2>
                </div>
                <div class="w-10 h-10 rounded-2xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-xl">
                    <i class="ri-price-tag-3-line"></i>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Durasi per Sesi (Menit) <span class="text-[#EB2F33]">*</span></label>
                    <input type="number" name="durasi_menit" value="{{ old('durasi_menit', $venue?->durasi_menit ?? 60) }}" min="30" max="180" step="15" required
                           class="w-36 px-4 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                </div>

                <!-- Tombol Samakan Tarif Seluruh Sesi -->
                <button type="button" onclick="samakanTarifSesi()"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-sky-200 bg-sky-50 hover:bg-sky-100 text-[#2C99D6] text-xs font-bold transition-all cursor-pointer">
                    <i class="ri-equalizer-line"></i>
                    <span>Samakan Tarif Seluruh Sesi</span>
                </button>
            </div>

            @php
                $firstCourtTarif = $venue?->tarif ?? collect();
                $defWkSiang = $firstCourtTarif->where('jenis_hari', 'weekday')->where('jenis_waktu', 'siang')->first()?->harga ?? 50000;
                $defWkMalam = $firstCourtTarif->where('jenis_hari', 'weekday')->where('jenis_waktu', 'malam')->first()?->harga ?? 75000;
                $defWkEndSiang = $firstCourtTarif->where('jenis_hari', 'weekend')->where('jenis_waktu', 'siang')->first()?->harga ?? 65000;
                $defWkEndMalam = $firstCourtTarif->where('jenis_hari', 'weekend')->where('jenis_waktu', 'malam')->first()?->harga ?? 90000;
            @endphp

            <!-- 4 Slot Tarif Sesi -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Weekday · Siang</span>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">Rp</span>
                        <input type="number" id="tarif_weekday_siang" name="tarif_weekday_siang" value="{{ old('tarif_weekday_siang', $defWkSiang) }}" required min="0" step="1000"
                               class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-extrabold text-slate-900 focus:outline-none focus:border-[#2C99D6]">
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-sky-50/50 border border-sky-100 space-y-1.5">
                    <span class="text-[11px] font-bold text-[#0F5B85] uppercase tracking-wider block">Weekday · Malam (Lampu)</span>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">Rp</span>
                        <input type="number" id="tarif_weekday_malam" name="tarif_weekday_malam" value="{{ old('tarif_weekday_malam', $defWkMalam) }}" required min="0" step="1000"
                               class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-extrabold text-[#2C99D6] focus:outline-none focus:border-[#2C99D6]">
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Weekend · Siang</span>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">Rp</span>
                        <input type="number" id="tarif_weekend_siang" name="tarif_weekend_siang" value="{{ old('tarif_weekend_siang', $defWkEndSiang) }}" required min="0" step="1000"
                               class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-extrabold text-slate-900 focus:outline-none focus:border-[#2C99D6]">
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-sky-50/50 border border-sky-100 space-y-1.5">
                    <span class="text-[11px] font-bold text-[#0F5B85] uppercase tracking-wider block">Weekend · Malam (Lampu)</span>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">Rp</span>
                        <input type="number" id="tarif_weekend_malam" name="tarif_weekend_malam" value="{{ old('tarif_weekend_malam', $defWkEndMalam) }}" required min="0" step="1000"
                               class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-extrabold text-[#2C99D6] focus:outline-none focus:border-[#2C99D6]">
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- BAGIAN 3: DETAIL PER COURT (WIZARD SLIDE & MULTI-COURT)  -->
        <!-- ========================================================= -->
        <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs space-y-6">
            <div class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#2C99D6]">Bagian 3 dari 3</span>
                    <h2 class="text-lg font-bold text-slate-900 mt-0.5">Detail Per Court</h2>
                </div>

                <!-- Kontrol Jumlah Court -->
                <div class="flex items-center gap-2">
                    <button type="button" onclick="addNewCourt()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#2C99D6] hover:bg-[#2380b5] text-white text-xs font-bold transition-all shadow-2xs cursor-pointer">
                        <i class="ri-add-line text-base"></i>
                        <span>Tambah Court</span>
                    </button>
                    <button type="button" id="btn-delete-court" onclick="deleteCurrentCourt()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-[#EB2F33] text-xs font-bold border border-red-100 transition-colors cursor-pointer">
                        <i class="ri-delete-bin-line"></i>
                        <span>Hapus Court Ini</span>
                    </button>
                </div>
            </div>

            <!-- Court Navigation Bar: Prev, Indicator, Next & Court Tabs -->
            <div class="bg-slate-50/80 rounded-2xl p-3 border border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <button type="button" id="btn-prev-court" onclick="navigateCourt('prev')"
                            class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 flex items-center justify-center font-bold text-sm shadow-2xs transition-colors cursor-pointer">
                        <i class="ri-arrow-left-s-line"></i>
                    </button>

                    <span id="court-counter-indicator" class="text-xs font-extrabold text-slate-800 px-3 py-1.5 rounded-lg bg-white border border-slate-200 shadow-2xs font-mono">
                        Court 1 dari 1
                    </span>

                    <button type="button" id="btn-next-court" onclick="navigateCourt('next')"
                            class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 flex items-center justify-center font-bold text-sm shadow-2xs transition-colors cursor-pointer">
                        <i class="ri-arrow-right-s-line"></i>
                    </button>
                </div>

                <!-- Court Tabs (Pills) -->
                <div id="court-tabs-container" class="flex items-center gap-1.5 overflow-x-auto py-1">
                    <!-- Diisi dinamis via JS -->
                </div>
            </div>

            <!-- Container Form Court Dinamis -->
            <div id="courts-wrapper">
                <!-- Diisi via JavaScript renderCourtPanels() -->
            </div>
        </div>

        <!-- Tombol Aksi Simpan di Bagian Bawah -->
        <div class="flex items-center justify-end gap-4 pt-4 border-t border-slate-200">
            <a href="{{ route('admin.lapangan') }}" class="px-6 py-3 rounded-2xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                Batal
            </a>
            <button type="submit" id="btn-submit-venue"
                    class="px-8 py-3 rounded-2xl bg-[#2C99D6] hover:bg-[#2380b5] active:scale-95 text-white font-extrabold text-xs sm:text-sm shadow-md shadow-sky-200 transition-all cursor-pointer">
                <i class="ri-save-line mr-1"></i>
                <span>{{ $isEdit ? 'Simpan Perubahan Lapangan & Court' : 'Simpan Lapangan & Court Baru' }}</span>
            </button>
        </div>
    </form>

</div>

<!-- ========================================================= -->
<!-- MODAL PREVIEW FOTO BESAR (SLIDE PREVIOUS / NEXT)           -->
<!-- ========================================================= -->
<div id="modal-image-preview" onclick="if(event.target === this) closeImageModal()" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-fade-in">
    <div class="relative max-w-4xl w-full bg-slate-900 rounded-3xl overflow-hidden shadow-2xl flex flex-col items-center">
        <!-- Header Modal -->
        <div class="w-full px-6 py-4 flex items-center justify-between border-b border-slate-800 text-white">
            <div class="flex items-center gap-2">
                <i class="ri-image-line text-[#2C99D6] text-lg"></i>
                <h3 id="modal-img-title" class="text-sm font-bold truncate">Preview Foto</h3>
            </div>
            <button type="button" onclick="closeImageModal()" class="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center transition-colors">
                <i class="ri-close-line text-lg"></i>
            </button>
        </div>

        <!-- Image Container with Prev/Next buttons -->
        <div class="relative w-full aspect-video max-h-[70vh] bg-black/40 flex items-center justify-center p-4">
            <img id="modal-img-element" src="#" alt="Preview" class="max-w-full max-h-full object-contain rounded-xl">

            <button type="button" id="modal-img-prev" onclick="slideImageModal('prev')"
                    class="absolute left-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/20 hover:bg-white/40 text-white flex items-center justify-center text-lg backdrop-blur-xs transition-colors">
                <i class="ri-arrow-left-s-line font-bold"></i>
            </button>
            <button type="button" id="modal-img-next" onclick="slideImageModal('next')"
                    class="absolute right-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/20 hover:bg-white/40 text-white flex items-center justify-center text-lg backdrop-blur-xs transition-colors">
                <i class="ri-arrow-right-s-line font-bold"></i>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Data Kategori dari Controller
    const CATEGORIES = @json($categories);

    // Initial Data Courts jika mode Edit
    const INITIAL_COURTS = @json($courts ?? []);

    let courtsData = [];
    let currentActiveCourtIndex = 0;

    // State Galeri Foto GOR (Min 3, Max 5)
    let activeGorPhotos = @json($venue?->daftar_foto_gor ?? ($venue?->foto_thumbnail ? [$venue->foto_thumbnail] : []));

    // Galeri gambar untuk modal slide zoom
    let galleryImages = [];
    let currentGalleryIndex = 0;

    document.addEventListener('DOMContentLoaded', () => {
        if (INITIAL_COURTS.length > 0) {
            courtsData = INITIAL_COURTS.map((c, idx) => {
                const wkSiang = c.tarif?.find(t => t.jenis_hari === 'weekday' && t.jenis_waktu === 'siang')?.harga;
                const wkMalam = c.tarif?.find(t => t.jenis_hari === 'weekday' && t.jenis_waktu === 'malam')?.harga;
                const wkEndSiang = c.tarif?.find(t => t.jenis_hari === 'weekend' && t.jenis_waktu === 'siang')?.harga;
                const wkEndMalam = c.tarif?.find(t => t.jenis_hari === 'weekend' && t.jenis_waktu === 'malam')?.harga;

                const cPhotos = (c.daftar_foto_court && c.daftar_foto_court.length) ? c.daftar_foto_court : (c.foto_court ? [c.foto_court] : []);

                return {
                    id: c.id,
                    nama_court: c.nama_court,
                    jenis_lapangan_id: c.jenis_lapangan_id,
                    tipe_area: c.tipe_area || 'Indoor',
                    jenis_lantai: c.jenis_lantai || '',
                    luas_court: c.luas_court || '',
                    status: c.status || 'aktif',
                    foto_court_url: c.foto_court || '',
                    photos: [...cPhotos],
                    foto_court_galeri_urls: cPhotos.join(','),
                    tarif_weekday_siang: wkSiang || '',
                    tarif_weekday_malam: wkMalam || '',
                    tarif_weekend_siang: wkEndSiang || '',
                    tarif_weekend_malam: wkEndMalam || '',
                };
            });
        } else {
            // Default 1 Court awal jika Tambah Baru
            courtsData = [{
                id: null,
                nama_court: 'Court 1',
                jenis_lapangan_id: CATEGORIES.length > 0 ? CATEGORIES[0].id : '',
                tipe_area: 'Indoor',
                jenis_lantai: 'Karpet Vinyl',
                luas_court: '15m x 7m',
                status: 'aktif',
                foto_court_url: '',
                photos: [],
                foto_court_galeri_urls: '',
                tarif_weekday_siang: '',
                tarif_weekday_malam: '',
                tarif_weekend_siang: '',
                tarif_weekend_malam: '',
            }];
        }

        renderGorThumbnails();
        renderCourtPanels();
        updateCourtNavigation();
        setupDragAndDrop();
        setupFormSubmitValidation();
    });

    // -------------------------------------------------------------
    // RENDER DETAIL PER COURT & WIZARD NAVIGATION
    // -------------------------------------------------------------
    function renderCourtPanels() {
        const wrapper = document.getElementById('courts-wrapper');
        const tabsContainer = document.getElementById('court-tabs-container');
        if (!wrapper || !tabsContainer) return;

        let panelsHtml = '';
        let tabsHtml = '';

        courtsData.forEach((court, idx) => {
            const isVisible = (idx === currentActiveCourtIndex);
            const activeTabClass = isVisible
                ? 'bg-[#2C99D6] text-white font-bold shadow-2xs'
                : 'bg-white text-slate-600 hover:bg-slate-100 font-medium border border-slate-200';

            tabsHtml += `
                <button type="button" onclick="selectCourtTab(${idx})"
                        class="px-3 py-1 rounded-xl text-xs transition-colors shrink-0 ${activeTabClass}">
                    ${court.nama_court || 'Court ' + (idx + 1)}
                </button>
            `;

            // Opsi Cabang Olahraga
            let catOptions = '';
            CATEGORIES.forEach(cat => {
                const isSelected = (cat.id == court.jenis_lapangan_id) ? 'selected' : '';
                catOptions += `<option value="${cat.id}" ${isSelected}>${cat.nama}</option>`;
            });

            panelsHtml += `
                <div id="court-panel-${idx}" class="court-panel space-y-5 ${isVisible ? '' : 'hidden'}">
                    ${court.id ? `<input type="hidden" name="courts[${idx}][id]" value="${court.id}">` : ''}

                    <!-- Baris 1: Nama Court, Cabang Olahraga, & Status Court -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Court <span class="text-[#EB2F33]">*</span></label>
                            <input type="text" name="courts[${idx}][nama_court]" value="${escapeHtml(court.nama_court)}" required
                                   oninput="updateCourtTabLabel(${idx}, this.value)"
                                   placeholder="Contoh: Court 1 - Badminton A"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Cabang Olahraga Court <span class="text-[#EB2F33]">*</span></label>
                            <select name="courts[${idx}][jenis_lapangan_id]" required
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                                ${catOptions}
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Status Court <span class="text-[#EB2F33]">*</span></label>
                            <select name="courts[${idx}][status]" required
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                                <option value="aktif" ${court.status === 'aktif' ? 'selected' : ''}>Aktif</option>
                                <option value="maintenance" ${court.status === 'maintenance' ? 'selected' : ''}>Maintenance</option>
                                <option value="nonaktif" ${court.status === 'nonaktif' ? 'selected' : ''}>Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <!-- Baris 2: Tipe Area, Jenis Lantai, & Luas Court -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Tipe Area <span class="text-[#EB2F33]">*</span></label>
                            <select name="courts[${idx}][tipe_area]" required
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                                <option value="Indoor" ${court.tipe_area === 'Indoor' ? 'selected' : ''}>Indoor</option>
                                <option value="Outdoor" ${court.tipe_area === 'Outdoor' ? 'selected' : ''}>Outdoor</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Jenis Lantai</label>
                            <input type="text" name="courts[${idx}][jenis_lantai]" value="${escapeHtml(court.jenis_lantai)}" placeholder="Contoh: Karpet Vinyl BWF / Parquet"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Luas / Ukuran Court</label>
                            <input type="text" name="courts[${idx}][luas_court]" value="${escapeHtml(court.luas_court)}" placeholder="Contoh: 15m x 7m"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                        </div>
                    </div>

                    <!-- Upload Foto Spesifik Court (Min 1, Maks 3 Foto) -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-bold text-slate-700">
                                Foto Court Ini <span class="text-[#EB2F33]">*</span>
                                <span class="font-normal text-slate-400 ml-1">(Minimal 1, Maksimal 3 Foto)</span>
                            </label>
                            <span id="court-photos-counter-${idx}" class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 font-mono">
                                ${(court.photos ? court.photos.length : (court.foto_court_url ? 1 : 0))} / 3 Foto
                            </span>
                        </div>

                        <input type="hidden" id="court-galeri-urls-${idx}" name="courts[${idx}][foto_court_galeri_urls]" value="${escapeHtml(court.foto_court_galeri_urls || (court.photos ? court.photos.join(',') : (court.foto_court_url || '')))}">
                        <input type="hidden" id="court-url-${idx}" name="courts[${idx}][foto_court_url]" value="${court.foto_court_url || ''}">

                        <div class="flex flex-col sm:flex-row items-start gap-4">
                            <!-- Thumbnails Strip di Kiri dengan Ikon (x) Hapus -->
                            <div id="court-thumbnails-strip-${idx}" class="flex flex-wrap items-center gap-2.5 shrink-0">
                                <!-- Di-render via renderCourtThumbnails(${idx}) -->
                            </div>

                            <!-- Dropzone Ringkas Court -->
                            <div id="court-dropzone-${idx}"
                                 onclick="triggerCourtFileInput(${idx})"
                                 class="flex-1 w-full border-2 border-dashed border-slate-200 hover:border-[#2C99D6] rounded-2xl p-4 text-center cursor-pointer transition-all bg-slate-50/50 hover:bg-sky-50/30 group">
                                <input type="file" id="court-file-${idx}" name="courts[${idx}][foto_court_galeri][]" accept="image/*" multiple class="sr-only" onchange="handleCourtFilesSelect(${idx}, this)">

                                <i class="ri-image-add-line text-2xl text-[#2C99D6]"></i>
                                <p class="text-xs font-bold text-slate-700 mt-1" id="court-dropzone-label-${idx}">Pilih atau Drag & Drop foto court</p>
                                <p class="text-[10px] text-slate-400" id="court-dropzone-sub-${idx}">Maksimal 3 foto (Format JPG, PNG, WEBP)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Tarif Spesifik Court & Tombol Terapkan ke Semua Court -->
                    <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700">Tarif Sesi Court Ini (Kosongkan bila sama dengan Default Venue)</span>
                            <button type="button" onclick="terapkanTarifKeSemuaCourt(${idx})"
                                    class="text-xs font-bold text-[#2C99D6] hover:underline flex items-center gap-1">
                                <i class="ri-share-forward-line"></i>
                                <span>Terapkan Tarif Ini ke Semua Court</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div>
                                <span class="text-[10px] text-slate-500 font-semibold block mb-1">Weekday · Siang</span>
                                <input type="number" name="courts[${idx}][tarif_weekday_siang]" value="${court.tarif_weekday_siang}" placeholder="Default"
                                       class="court-wk-siang w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-500 font-semibold block mb-1">Weekday · Malam</span>
                                <input type="number" name="courts[${idx}][tarif_weekday_malam]" value="${court.tarif_weekday_malam}" placeholder="Default"
                                       class="court-wk-malam w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-500 font-semibold block mb-1">Weekend · Siang</span>
                                <input type="number" name="courts[${idx}][tarif_weekend_siang]" value="${court.tarif_weekend_siang}" placeholder="Default"
                                       class="court-wkend-siang w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-500 font-semibold block mb-1">Weekend · Malam</span>
                                <input type="number" name="courts[${idx}][tarif_weekend_malam]" value="${court.tarif_weekend_malam}" placeholder="Default"
                                       class="court-wkend-malam w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-[#2C99D6]">
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });

        wrapper.innerHTML = panelsHtml;
        tabsContainer.innerHTML = tabsHtml;

        // Render thumbnail foto tiap court
        courtsData.forEach((_, idx) => renderCourtThumbnails(idx));
    }

    function selectCourtTab(index) {
        currentActiveCourtIndex = index;
        updateCourtNavigation();
        document.querySelectorAll('.court-panel').forEach((p, idx) => {
            p.classList.toggle('hidden', idx !== index);
        });
        document.querySelectorAll('#court-tabs-container button').forEach((btn, idx) => {
            if (idx === index) {
                btn.className = 'px-3 py-1 rounded-xl text-xs transition-colors shrink-0 bg-[#2C99D6] text-white font-bold shadow-2xs';
            } else {
                btn.className = 'px-3 py-1 rounded-xl text-xs transition-colors shrink-0 bg-white text-slate-600 hover:bg-slate-100 font-medium border border-slate-200';
            }
        });
    }

    function navigateCourt(direction) {
        if (direction === 'prev' && currentActiveCourtIndex > 0) {
            selectCourtTab(currentActiveCourtIndex - 1);
        } else if (direction === 'next' && currentActiveCourtIndex < courtsData.length - 1) {
            selectCourtTab(currentActiveCourtIndex + 1);
        }
    }

    function updateCourtNavigation() {
        const prevBtn = document.getElementById('btn-prev-court');
        const nextBtn = document.getElementById('btn-next-court');
        const indicator = document.getElementById('court-counter-indicator');
        const delBtn = document.getElementById('btn-delete-court');

        if (indicator) {
            indicator.innerText = `Court ${currentActiveCourtIndex + 1} dari ${courtsData.length}`;
        }
        if (prevBtn) prevBtn.disabled = (currentActiveCourtIndex === 0);
        if (nextBtn) nextBtn.disabled = (currentActiveCourtIndex === courtsData.length - 1);
        if (delBtn) delBtn.disabled = (courtsData.length <= 1);
    }

    function updateCourtTabLabel(index, val) {
        if (courtsData[index]) {
            courtsData[index].nama_court = val;
            const tabs = document.querySelectorAll('#court-tabs-container button');
            if (tabs[index]) {
                tabs[index].innerText = val || `Court ${index + 1}`;
            }
        }
    }

    function addNewCourt() {
        // Simpan nilai input court yang ada saat ini sebelum menambah
        syncCurrentCourtInputs();

        const newIndex = courtsData.length;
        courtsData.push({
            id: null,
            nama_court: `Court ${newIndex + 1}`,
            jenis_lapangan_id: CATEGORIES.length > 0 ? CATEGORIES[0].id : '',
            tipe_area: 'Indoor',
            jenis_lantai: 'Karpet Vinyl',
            luas_court: '15m x 7m',
            status: 'aktif',
            foto_court_url: '',
            tarif_weekday_siang: '',
            tarif_weekday_malam: '',
            tarif_weekend_siang: '',
            tarif_weekend_malam: '',
        });

        currentActiveCourtIndex = newIndex;
        renderCourtPanels();
        updateCourtNavigation();
    }

    function deleteCurrentCourt() {
        if (courtsData.length <= 1) {
            alert('Minimal harus ada 1 court pada venue ini.');
            return;
        }

        if (confirm(`Hapus ${courtsData[currentActiveCourtIndex].nama_court || 'court ini'}?`)) {
            courtsData.splice(currentActiveCourtIndex, 1);
            if (currentActiveCourtIndex >= courtsData.length) {
                currentActiveCourtIndex = courtsData.length - 1;
            }
            renderCourtPanels();
            updateCourtNavigation();
        }
    }

    function syncCurrentCourtInputs() {
        courtsData.forEach((c, idx) => {
            const panel = document.getElementById(`court-panel-${idx}`);
            if (!panel) return;

            const nameInput = panel.querySelector(`input[name="courts[${idx}][nama_court]"]`);
            if (nameInput) c.nama_court = nameInput.value;

            const catSelect = panel.querySelector(`select[name="courts[${idx}][jenis_lapangan_id]"]`);
            if (catSelect) c.jenis_lapangan_id = catSelect.value;

            const areaSelect = panel.querySelector(`select[name="courts[${idx}][tipe_area]"]`);
            if (areaSelect) c.tipe_area = areaSelect.value;

            const floorInput = panel.querySelector(`input[name="courts[${idx}][jenis_lantai]"]`);
            if (floorInput) c.jenis_lantai = floorInput.value;

            const sizeInput = panel.querySelector(`input[name="courts[${idx}][luas_court]"]`);
            if (sizeInput) c.luas_court = sizeInput.value;

            const statusSelect = panel.querySelector(`select[name="courts[${idx}][status]"]`);
            if (statusSelect) c.status = statusSelect.value;

            const wkSiang = panel.querySelector(`input[name="courts[${idx}][tarif_weekday_siang]"]`);
            if (wkSiang) c.tarif_weekday_siang = wkSiang.value;

            const wkMalam = panel.querySelector(`input[name="courts[${idx}][tarif_weekday_malam]"]`);
            if (wkMalam) c.tarif_weekday_malam = wkMalam.value;

            const wkEndSiang = panel.querySelector(`input[name="courts[${idx}][tarif_weekend_siang]"]`);
            if (wkEndSiang) c.tarif_weekend_siang = wkEndSiang.value;

            const wkEndMalam = panel.querySelector(`input[name="courts[${idx}][tarif_weekend_malam]"]`);
            if (wkEndMalam) c.tarif_weekend_malam = wkEndMalam.value;
        });
    }

    // -------------------------------------------------------------
    // FUNGSI TARIF: SAMAKAN & TERAPKAN KE SEMUA COURT
    // -------------------------------------------------------------
    function samakanTarifSesi() {
        const val = document.getElementById('tarif_weekday_siang').value;
        if (!val) {
            alert('Masukkan nominal tarif Weekday · Siang terlebih dahulu.');
            return;
        }
        document.getElementById('tarif_weekday_malam').value = val;
        document.getElementById('tarif_weekend_siang').value = val;
        document.getElementById('tarif_weekend_malam').value = val;
    }

    function terapkanTarifKeSemuaCourt(sourceIdx) {
        const panel = document.getElementById(`court-panel-${sourceIdx}`);
        if (!panel) return;

        const wkSiang = panel.querySelector('.court-wk-siang')?.value || document.getElementById('tarif_weekday_siang').value;
        const wkMalam = panel.querySelector('.court-wk-malam')?.value || document.getElementById('tarif_weekday_malam').value;
        const wkEndSiang = panel.querySelector('.court-wkend-siang')?.value || document.getElementById('tarif_weekend_siang').value;
        const wkEndMalam = panel.querySelector('.court-wkend-malam')?.value || document.getElementById('tarif_weekend_malam').value;

        courtsData.forEach((c, idx) => {
            const p = document.getElementById(`court-panel-${idx}`);
            if (p) {
                const s1 = p.querySelector('.court-wk-siang'); if (s1) s1.value = wkSiang;
                const s2 = p.querySelector('.court-wk-malam'); if (s2) s2.value = wkMalam;
                const s3 = p.querySelector('.court-wkend-siang'); if (s3) s3.value = wkEndSiang;
                const s4 = p.querySelector('.court-wkend-malam'); if (s4) s4.value = wkEndMalam;
            }
            c.tarif_weekday_siang = wkSiang;
            c.tarif_weekday_malam = wkMalam;
            c.tarif_weekend_siang = wkEndSiang;
            c.tarif_weekend_malam = wkEndMalam;
        });

        alert('Tarif berhasil diterapkan ke seluruh ' + courtsData.length + ' court.');
    }

    // -------------------------------------------------------------
    // UPLOAD FOTO & PREVIEW & DRAG-AND-DROP (GOR & COURTS)
    // -------------------------------------------------------------
    function triggerGorFileInput() {
        if (activeGorPhotos.length >= 5) {
            alert('Maksimal 5 foto untuk galeri GOR telah tercapai. Hapus salah satu foto terlebih dahulu untuk menggantinya.');
            return;
        }
        document.getElementById('gor-file-input').click();
    }

    function handleGorFilesSelect(input) {
        if (!input.files || input.files.length === 0) return;
        const priorFiles = input._selectedFiles || [];
        const availableSlots = 5 - (activeGorPhotos.length - priorFiles.length);
        if (availableSlots <= 0) { alert('Maksimal 5 foto untuk galeri GOR.'); input.value = ''; return; }

        const filesToProcess = Array.from(input.files).slice(0, availableSlots);
        if (input.files.length > availableSlots) alert(`Hanya ${availableSlots} foto yang dapat ditambahkan ke galeri GOR.`);
        const retainedFiles = Array.from(input.files).slice(0, availableSlots);
        const transfer = new DataTransfer();
        priorFiles.slice(0, Math.max(0, availableSlots - retainedFiles.length)).forEach(file => transfer.items.add(file));
        retainedFiles.forEach(file => transfer.items.add(file));
        input._selectedFiles = Array.from(transfer.files);
        input.files = transfer.files;
        let loadedCount = 0;

        filesToProcess.forEach(file => {
            const reader = new FileReader();
            reader.onload = function(e) {
                if (activeGorPhotos.length < 5) {
                    activeGorPhotos.push(e.target.result);
                }
                loadedCount++;
                if (loadedCount === filesToProcess.length) {
                    renderGorThumbnails();
                }
            };
            reader.readAsDataURL(file);
        });
    }

    function renderGorThumbnails() {
        const strip = document.getElementById('gor-thumbnails-strip');
        const counter = document.getElementById('gor-photos-counter');
        const urlsInput = document.getElementById('gor-galeri-urls');
        const thumbInput = document.getElementById('thumb-url-input');
        const dropzone = document.getElementById('gor-dropzone');
        const dropzoneLabel = document.getElementById('gor-dropzone-label');
        const dropzoneSub = document.getElementById('gor-dropzone-sub');

        if (!strip) return;

        let html = '';
        activeGorPhotos.forEach((src, idx) => {
            html += `
                <div class="relative w-24 h-20 sm:w-28 sm:h-24 rounded-2xl border border-slate-200 bg-slate-100 overflow-hidden shadow-2xs group shrink-0">
                    <img src="${src}" alt="Foto GOR ${idx + 1}"
                         onclick="openImageModal('${src}', 'Foto GOR ${idx + 1}')"
                         class="w-full h-full object-cover cursor-pointer hover:scale-105 transition-transform" title="Klik untuk perbesar">

                    ${idx === 0 ? '<span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-[#2C99D6] text-white">Utama</span>' : ''}

                    <button type="button" onclick="removeGorPhoto(${idx})"
                            class="absolute top-1 right-1 w-6 h-6 rounded-full bg-red-500 hover:bg-red-600 text-white flex items-center justify-center text-xs shadow-md transition-transform hover:scale-110 cursor-pointer"
                            title="Hapus foto ini">
                        <i class="ri-close-line"></i>
                    </button>
                </div>
            `;
        });

        strip.innerHTML = html;

        if (counter) {
            counter.innerText = `${activeGorPhotos.length} / 5 Foto`;
            if (activeGorPhotos.length < 3) {
                counter.className = 'text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 font-mono border border-amber-200';
            } else {
                counter.className = 'text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-mono border border-emerald-200';
            }
        }

        if (urlsInput) {
            urlsInput.value = activeGorPhotos.filter(src => !src.startsWith('data:')).join(',');
        }
        if (thumbInput) {
            thumbInput.value = activeGorPhotos.find(src => !src.startsWith('data:')) || '';
        }

        if (dropzone) {
            if (activeGorPhotos.length >= 5) {
                dropzone.classList.add('opacity-50', 'bg-slate-100', 'cursor-not-allowed');
                dropzone.classList.remove('hover:border-[#2C99D6]', 'hover:bg-sky-50/30', 'cursor-pointer');
                if (dropzoneLabel) dropzoneLabel.innerHTML = '<span class="text-slate-400 font-bold">Maksimal 5 foto telah tercapai</span>';
                if (dropzoneSub) dropzoneSub.innerText = 'Hapus salah satu foto jika ingin mengganti';
            } else {
                dropzone.classList.remove('opacity-50', 'bg-slate-100', 'cursor-not-allowed');
                dropzone.classList.add('hover:border-[#2C99D6]', 'hover:bg-sky-50/30', 'cursor-pointer');
                if (dropzoneLabel) dropzoneLabel.innerHTML = 'Pilih atau <span class="text-[#2C99D6]">Drag & Drop</span> foto GOR';
                if (dropzoneSub) dropzoneSub.innerText = `Format JPG, PNG, WEBP (tersisa ${5 - activeGorPhotos.length} slot)`;
            }
        }

        updateGalleryImages();
    }

    function removeGorPhoto(index) {
        activeGorPhotos.splice(index, 1);
        renderGorThumbnails();
    }

    // --- Court Photos Handlers ---
    function triggerCourtFileInput(courtIdx) {
        const c = courtsData[courtIdx];
        const photos = c.photos || [];
        if (photos.length >= 3) {
            alert('Maksimal 3 foto untuk court ini telah tercapai.');
            return;
        }
        const fileInput = document.getElementById(`court-file-${courtIdx}`);
        if (fileInput) fileInput.click();
    }

    function handleCourtFilesSelect(courtIdx, input) {
        if (!input.files || input.files.length === 0) return;
        const c = courtsData[courtIdx];
        if (!c.photos) c.photos = [];

        const priorFiles = input._selectedFiles || [];
        const availableSlots = 3 - (c.photos.length - priorFiles.length);
        if (availableSlots <= 0) return;

        const filesToProcess = Array.from(input.files).slice(0, availableSlots);
        if (input.files.length > availableSlots) alert(`Hanya ${availableSlots} foto yang dapat ditambahkan ke galeri court ini.`);
        const transfer = new DataTransfer();
        priorFiles.slice(0, Math.max(0, availableSlots - filesToProcess.length)).forEach(file => transfer.items.add(file));
        filesToProcess.forEach(file => transfer.items.add(file));
        input._selectedFiles = Array.from(transfer.files);
        input.files = transfer.files;
        let loadedCount = 0;

        filesToProcess.forEach(file => {
            const reader = new FileReader();
            reader.onload = function(e) {
                if (c.photos.length < 3) {
                    c.photos.push(e.target.result);
                }
                loadedCount++;
                if (loadedCount === filesToProcess.length) {
                    renderCourtThumbnails(courtIdx);
                }
            };
            reader.readAsDataURL(file);
        });
    }

    function renderCourtThumbnails(courtIdx) {
        const c = courtsData[courtIdx];
        if (!c) return;
        if (!c.photos) {
            c.photos = c.foto_court_url ? [c.foto_court_url] : [];
        }

        const strip = document.getElementById(`court-thumbnails-strip-${courtIdx}`);
        const counter = document.getElementById(`court-photos-counter-${courtIdx}`);
        const urlsInput = document.getElementById(`court-galeri-urls-${courtIdx}`);
        const mainUrlInput = document.getElementById(`court-url-${courtIdx}`);
        const dropzone = document.getElementById(`court-dropzone-${courtIdx}`);
        const dropzoneLabel = document.getElementById(`court-dropzone-label-${courtIdx}`);
        const dropzoneSub = document.getElementById(`court-dropzone-sub-${courtIdx}`);

        if (strip) {
            let html = '';
            c.photos.forEach((src, pIdx) => {
                html += `
                    <div class="relative w-20 h-16 rounded-xl border border-slate-200 bg-slate-100 overflow-hidden shadow-2xs group shrink-0">
                        <img src="${src}" alt="Foto Court"
                             onclick="openImageModal('${src}', 'Foto Court ${escapeHtml(c.nama_court)}')"
                             class="w-full h-full object-cover cursor-pointer hover:scale-105 transition-transform" title="Klik untuk perbesar">

                        <button type="button" onclick="removeCourtPhotoItem(${courtIdx}, ${pIdx})"
                                class="absolute top-1 right-1 w-5 h-5 rounded-full bg-red-500 hover:bg-red-600 text-white flex items-center justify-center text-[10px] shadow-md transition-transform hover:scale-110 cursor-pointer"
                                title="Hapus foto ini">
                            <i class="ri-close-line"></i>
                        </button>
                    </div>
                `;
            });
            strip.innerHTML = html;
        }

        if (counter) {
            counter.innerText = `${c.photos.length} / 3 Foto`;
            counter.className = (c.photos.length < 1)
                ? 'text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-mono border border-amber-200'
                : 'text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-mono border border-emerald-200';
        }

        if (urlsInput) {
            urlsInput.value = c.photos.filter(src => !src.startsWith('data:')).join(',');
        }
        if (mainUrlInput) {
            mainUrlInput.value = c.photos.find(src => !src.startsWith('data:')) || '';
            c.foto_court_url = c.photos[0] || '';
        }

        if (dropzone) {
            if (c.photos.length >= 3) {
                dropzone.classList.add('opacity-50', 'bg-slate-100', 'cursor-not-allowed');
                dropzone.classList.remove('hover:border-[#2C99D6]', 'hover:bg-sky-50/30', 'cursor-pointer');
                if (dropzoneLabel) dropzoneLabel.innerHTML = '<span class="text-slate-400 font-bold">Maksimal 3 foto tercapai</span>';
                if (dropzoneSub) dropzoneSub.innerText = 'Hapus foto untuk mengganti';
            } else {
                dropzone.classList.remove('opacity-50', 'bg-slate-100', 'cursor-not-allowed');
                dropzone.classList.add('hover:border-[#2C99D6]', 'hover:bg-sky-50/30', 'cursor-pointer');
                if (dropzoneLabel) dropzoneLabel.innerHTML = 'Pilih atau Drag & Drop foto court';
                if (dropzoneSub) dropzoneSub.innerText = `Maksimal 3 foto (tersisa ${3 - c.photos.length} slot)`;
            }
        }

        updateGalleryImages();
    }

    function removeCourtPhotoItem(courtIdx, photoIdx) {
        const c = courtsData[courtIdx];
        if (c && c.photos) {
            c.photos.splice(photoIdx, 1);
            renderCourtThumbnails(courtIdx);
        }
    }

    function setupDragAndDrop() {
        ['dragenter', 'dragover', 'drop'].forEach(eventName => {
            window.addEventListener(eventName, event => event.preventDefault());
        });
        const gorDropzone = document.getElementById('gor-dropzone');
        if (gorDropzone) {
            ['dragenter', 'dragover'].forEach(eventName => {
                gorDropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    gorDropzone.classList.add('border-[#2C99D6]', 'bg-sky-50/50');
                }, false);
            });
            ['dragleave', 'drop'].forEach(eventName => {
                gorDropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    gorDropzone.classList.remove('border-[#2C99D6]', 'bg-sky-50/50');
                }, false);
            });
            gorDropzone.addEventListener('drop', (e) => {
                const dt = e.dataTransfer;
                if (dt.files && dt.files.length > 0) {
                    const input = document.getElementById('gor-file-input');
                    input.files = dt.files;
                    handleGorFilesSelect(input);
                }
            });
        }

        document.addEventListener('dragover', event => {
            const dropzone = event.target.closest('[id^="court-dropzone-"]');
            if (dropzone) {
                event.preventDefault();
                dropzone.classList.add('border-[#2C99D6]', 'bg-sky-50/50');
            }
        });
        document.addEventListener('dragleave', event => {
            const dropzone = event.target.closest('[id^="court-dropzone-"]');
            if (dropzone && !dropzone.contains(event.relatedTarget)) dropzone.classList.remove('border-[#2C99D6]', 'bg-sky-50/50');
        });
        document.addEventListener('drop', event => {
            const dropzone = event.target.closest('[id^="court-dropzone-"]');
            if (!dropzone || !event.dataTransfer?.files?.length) return;
            event.preventDefault();
            const courtIdx = Number(dropzone.id.replace('court-dropzone-', ''));
            const input = document.getElementById(`court-file-${courtIdx}`);
            if (input) {
                input.files = event.dataTransfer.files;
                handleCourtFilesSelect(courtIdx, input);
            }
            dropzone.classList.remove('border-[#2C99D6]', 'bg-sky-50/50');
        });
    }

    function setupFormSubmitValidation() {
        const form = document.getElementById('venue-form');
        if (!form) return;

        form.addEventListener('submit', function(e) {
            // Validasi foto GOR minimal 3
            if (activeGorPhotos.length < 3) {
                e.preventDefault();
                alert('Foto galeri GOR minimal 3 foto (saat ini ' + activeGorPhotos.length + ' foto). Silakan tambahkan minimal 3 foto.');
                window.scrollTo({ top: 100, behavior: 'smooth' });
                return false;
            }

            // Validasi tiap court minimal 1 foto
            for (let i = 0; i < courtsData.length; i++) {
                const c = courtsData[i];
                const pCount = (c.photos ? c.photos.length : (c.foto_court_url ? 1 : 0));
                if (pCount < 1) {
                    e.preventDefault();
                    selectCourtTab(i);
                    alert(`Court "${c.nama_court || 'Court ' + (i + 1)}" wajib memiliki minimal 1 foto.`);
                    return false;
                }
            }
        });
    }

    // -------------------------------------------------------------
    // MODAL PREVIEW FOTO BESAR & SLIDE PREVIOUS / NEXT
    // -------------------------------------------------------------
    function updateGalleryImages() {
        galleryImages = [];

        // 1. Thumbnail GOR jika ada
        const thumbImg = document.getElementById('thumb-preview-img');
        const thumbBox = document.getElementById('thumb-preview-box');
        if (thumbImg && thumbBox && !thumbBox.classList.contains('hidden') && thumbImg.src && thumbImg.src !== window.location.href + '#') {
            galleryImages.push({
                src: thumbImg.src,
                title: 'Foto Thumbnail GOR Utama',
            });
        }

        // 2. Foto-foto Court yang aktif
        courtsData.forEach((c, idx) => {
            const courtImg = document.getElementById(`court-preview-img-${idx}`);
            const courtBox = document.getElementById(`court-preview-box-${idx}`);
            if (courtImg && courtBox && !courtBox.classList.contains('hidden') && courtImg.src && courtImg.src !== window.location.href + '#') {
                galleryImages.push({
                    src: courtImg.src,
                    title: `Foto ${c.nama_court || 'Court ' + (idx + 1)}`,
                });
            }
        });
    }

    function openImageModal(imgSrc, title) {
        updateGalleryImages();

        let foundIndex = galleryImages.findIndex(item => item.src === imgSrc);
        if (foundIndex === -1) {
            galleryImages.unshift({ src: imgSrc, title: title || 'Foto Venue' });
            foundIndex = 0;
        }

        currentGalleryIndex = foundIndex;
        showGalleryModalImage(currentGalleryIndex);

        const modal = document.getElementById('modal-image-preview');
        if (modal) modal.classList.remove('hidden');
    }

    function showGalleryModalImage(index) {
        if (galleryImages.length === 0) return;
        const current = galleryImages[index];
        document.getElementById('modal-img-element').src = current.src;
        document.getElementById('modal-img-title').innerText = `${current.title} (${index + 1} dari ${galleryImages.length})`;

        document.getElementById('modal-img-prev').style.display = (galleryImages.length > 1) ? 'flex' : 'none';
        document.getElementById('modal-img-next').style.display = (galleryImages.length > 1) ? 'flex' : 'none';
    }

    function slideImageModal(direction) {
        if (galleryImages.length <= 1) return;
        if (direction === 'prev') {
            currentGalleryIndex = (currentGalleryIndex > 0) ? currentGalleryIndex - 1 : galleryImages.length - 1;
        } else {
            currentGalleryIndex = (currentGalleryIndex < galleryImages.length - 1) ? currentGalleryIndex + 1 : 0;
        }
        showGalleryModalImage(currentGalleryIndex);
    }

    function closeImageModal() {
        const modal = document.getElementById('modal-image-preview');
        if (modal) modal.classList.add('hidden');
    }

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeImageModal();
    });

    // -------------------------------------------------------------
    // CUSTOM FASILITAS
    // -------------------------------------------------------------
    let customFasilitasArray = [];

    function addCustomFasilitas() {
        const input = document.getElementById('custom-fasilitas-input');
        const val = input.value.trim();
        if (!val) return;

        if (!customFasilitasArray.includes(val)) {
            customFasilitasArray.push(val);
            renderCustomFasilitasTags();
        }
        input.value = '';
    }

    function removeCustomFasilitas(item) {
        customFasilitasArray = customFasilitasArray.filter(f => f !== item);
        renderCustomFasilitasTags();
    }

    function renderCustomFasilitasTags() {
        const container = document.getElementById('custom-fasilitas-tags');
        const hiddenInput = document.getElementById('custom-fasilitas-hidden');
        if (!container || !hiddenInput) return;

        hiddenInput.value = customFasilitasArray.join(',');

        let html = '';
        customFasilitasArray.forEach(item => {
            html += `
                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-sky-100 text-[#0F5B85] border border-sky-200">
                    <span>${escapeHtml(item)}</span>
                    <button type="button" onclick="removeCustomFasilitas('${escapeJs(item)}')" class="hover:text-red-500 font-bold ml-1">
                        &times;
                    </button>
                </span>
            `;
        });
        container.innerHTML = html;
    }

    // Helper Escaping
    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function escapeJs(str) {
        if (!str) return '';
        return String(str).replace(/'/g, "\\'");
    }
</script>
@endpush
@endsection
