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

            <!-- Upload Thumbnail Utama GOR (Drag & Drop + Preview + Modal Zoom + Hapus) -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-2">Foto Thumbnail Utama GOR <span class="text-[#EB2F33]">*</span></label>
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                    <!-- Dropzone -->
                    <div id="thumb-dropzone"
                         onclick="document.getElementById('thumb-file-input').click()"
                         class="flex-1 w-full border-2 border-dashed border-slate-200 hover:border-[#2C99D6] rounded-2xl p-6 text-center cursor-pointer transition-all bg-slate-50/50 hover:bg-sky-50/30 group">
                        <input type="file" id="thumb-file-input" name="foto_thumbnail" accept="image/*" class="sr-only" onchange="handleThumbnailSelect(this)">
                        <input type="hidden" id="thumb-url-input" name="foto_thumbnail_url" value="{{ old('foto_thumbnail_url', $venue?->foto_thumbnail) }}">

                        <div class="w-12 h-12 rounded-2xl bg-white border border-slate-200 text-[#2C99D6] flex items-center justify-center text-2xl mx-auto shadow-2xs group-hover:scale-105 transition-transform">
                            <i class="ri-upload-cloud-2-line"></i>
                        </div>
                        <p class="text-xs font-bold text-slate-700 mt-2">
                            Klik untuk memilih file atau <span class="text-[#2C99D6]">Drag & Drop</span> gambar ke sini
                        </p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Format JPG, PNG, WEBP maks 5MB</p>
                    </div>

                    <!-- Kotak Preview Kecil -->
                    <div id="thumb-preview-box" class="{{ !empty($venue?->foto_thumbnail) ? '' : 'hidden' }} relative w-36 h-28 rounded-2xl border border-slate-200 bg-slate-100 overflow-hidden shrink-0 shadow-2xs group">
                        <img id="thumb-preview-img" src="{{ $venue?->foto_thumbnail ?: '#' }}" alt="Preview Thumbnail"
                             onclick="openImageModal(this.src, 'Foto Thumbnail GOR')"
                             class="w-full h-full object-cover cursor-pointer hover:scale-105 transition-transform" title="Klik untuk perbesar">

                        <!-- Overlay Hover Action -->
                        <div class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                            <button type="button" onclick="openImageModal(document.getElementById('thumb-preview-img').src, 'Foto Thumbnail GOR')" class="w-8 h-8 rounded-full bg-white text-slate-800 flex items-center justify-center text-sm shadow-md" title="Perbesar">
                                <i class="ri-zoom-in-line"></i>
                            </button>
                            <button type="button" onclick="removeThumbnail()" class="w-8 h-8 rounded-full bg-[#EB2F33] text-white flex items-center justify-center text-sm shadow-md" title="Hapus Foto">
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        </div>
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
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Jam Buka Venue <span class="text-[#EB2F33]">*</span></label>
                    <input type="time" name="jam_buka" value="{{ old('jam_buka', $venue ? substr($venue->jam_buka, 0, 5) : '08:00') }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Jam Tutup Venue <span class="text-[#EB2F33]">*</span></label>
                    <input type="time" name="jam_tutup" value="{{ old('jam_tutup', $venue ? substr($venue->jam_tutup, 0, 5) : '22:00') }}" required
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
                        <i class="ri-add-line"></i>
                        <span>+ Tambah Court</span>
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
<div id="modal-image-preview" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-fade-in">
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

                return {
                    id: c.id,
                    nama_court: c.nama_court,
                    jenis_lapangan_id: c.jenis_lapangan_id,
                    tipe_area: c.tipe_area || 'Indoor',
                    jenis_lantai: c.jenis_lantai || '',
                    luas_court: c.luas_court || '',
                    status: c.status || 'aktif',
                    foto_court_url: c.foto_court || '',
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
                tarif_weekday_siang: '',
                tarif_weekday_malam: '',
                tarif_weekend_siang: '',
                tarif_weekend_malam: '',
            }];
        }

        renderCourtPanels();
        updateCourtNavigation();
        setupDragAndDrop();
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

                    <!-- Upload Foto Court Spesifik (Drag & Drop + Preview Kecil + Modal Zoom + Hapus) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Foto Spesifik Court Ini</label>
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            <div class="flex-1 w-full border-2 border-dashed border-slate-200 hover:border-[#2C99D6] rounded-2xl p-4 text-center cursor-pointer transition-all bg-slate-50/50 hover:bg-sky-50/30 group"
                                 onclick="document.getElementById('court-file-${idx}').click()">
                                <input type="file" id="court-file-${idx}" name="courts[${idx}][foto_court]" accept="image/*" class="sr-only" onchange="handleCourtPhotoSelect(${idx}, this)">
                                <input type="hidden" id="court-url-${idx}" name="courts[${idx}][foto_court_url]" value="${court.foto_court_url}">

                                <i class="ri-image-add-line text-2xl text-[#2C99D6]"></i>
                                <p class="text-xs font-bold text-slate-700 mt-1">Pilih atau Drag & Drop foto court</p>
                            </div>

                            <div id="court-preview-box-${idx}" class="${court.foto_court_url ? '' : 'hidden'} relative w-32 h-24 rounded-2xl border border-slate-200 bg-slate-100 overflow-hidden shrink-0 shadow-2xs group">
                                <img id="court-preview-img-${idx}" src="${court.foto_court_url || '#'}" alt="Preview Court"
                                     onclick="openImageModal(this.src, 'Foto Court ${escapeHtml(court.nama_court)}')"
                                     class="w-full h-full object-cover cursor-pointer hover:scale-105 transition-transform" title="Klik untuk perbesar">

                                <div class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                                    <button type="button" onclick="openImageModal(document.getElementById('court-preview-img-${idx}').src, 'Foto Court ${escapeHtml(court.nama_court)}')" class="w-7 h-7 rounded-full bg-white text-slate-800 flex items-center justify-center text-xs shadow-md">
                                        <i class="ri-zoom-in-line"></i>
                                    </button>
                                    <button type="button" onclick="removeCourtPhoto(${idx})" class="w-7 h-7 rounded-full bg-[#EB2F33] text-white flex items-center justify-center text-xs shadow-md">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </div>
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
    // UPLOAD FOTO & PREVIEW & DRAG-AND-DROP
    // -------------------------------------------------------------
    function setupDragAndDrop() {
        const dropzone = document.getElementById('thumb-dropzone');
        if (!dropzone) return;

        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('border-[#2C99D6]', 'bg-sky-50/50');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('border-[#2C99D6]', 'bg-sky-50/50');
            }, false);
        });

        dropzone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files.length > 0) {
                const fileInput = document.getElementById('thumb-file-input');
                fileInput.files = files;
                handleThumbnailSelect(fileInput);
            }
        });
    }

    function handleThumbnailSelect(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewImg = document.getElementById('thumb-preview-img');
                const previewBox = document.getElementById('thumb-preview-box');
                previewImg.src = e.target.result;
                previewBox.classList.remove('hidden');
                updateGalleryImages();
            }
            reader.readAsDataURL(file);
        }
    }

    function removeThumbnail() {
        document.getElementById('thumb-file-input').value = '';
        document.getElementById('thumb-url-input').value = '';
        document.getElementById('thumb-preview-img').src = '#';
        document.getElementById('thumb-preview-box').classList.add('hidden');
        updateGalleryImages();
    }

    function handleCourtPhotoSelect(idx, input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewImg = document.getElementById(`court-preview-img-${idx}`);
                const previewBox = document.getElementById(`court-preview-box-${idx}`);
                if (previewImg && previewBox) {
                    previewImg.src = e.target.result;
                    previewBox.classList.remove('hidden');
                    courtsData[idx].foto_court_url = e.target.result;
                    updateGalleryImages();
                }
            }
            reader.readAsDataURL(file);
        }
    }

    function removeCourtPhoto(idx) {
        const fileInput = document.getElementById(`court-file-${idx}`);
        const urlInput = document.getElementById(`court-url-${idx}`);
        const previewImg = document.getElementById(`court-preview-img-${idx}`);
        const previewBox = document.getElementById(`court-preview-box-${idx}`);

        if (fileInput) fileInput.value = '';
        if (urlInput) urlInput.value = '';
        if (previewImg) previewImg.src = '#';
        if (previewBox) previewBox.classList.add('hidden');
        if (courtsData[idx]) courtsData[idx].foto_court_url = '';
        updateGalleryImages();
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
