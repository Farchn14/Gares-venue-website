@extends('layouts.admin')

@section('title', 'Lapangan & Tarif — Admin Garés')
@section('page_title', 'Lapangan & Tarif')
@section('page_subtitle', 'Kelola data master venue olahraga, spesifikasi court, fasilitas, dan tarif.')

@section('content')
<div class="space-y-6">

    <!-- Top Action Bar: Judul & Tombol Tambah Lapangan (Sesuai Wireframe Garés Admin — Lapangan & Tarif.png) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Daftar Venue & Court Olahraga</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Total terdaftar: <span class="font-bold text-[#2C99D6]">{{ $venuesCollection->count() }} Venue / GOR</span>
            </p>
        </div>

        <a href="{{ route('admin.lapangan.create') }}"
           class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-2xl bg-[#2C99D6] hover:bg-[#2380b5] active:scale-95 text-white font-bold text-xs sm:text-sm tracking-wide shadow-md shadow-sky-200 transition-all shrink-0 cursor-pointer">
            <i class="ri-add-line text-lg"></i>
            <span>Tambah Lapangan</span>
        </a>
    </div>

    <!-- Filter Bar Sejajar (Search Nama Lapangan/GOR, Filter Cabang Olahraga, Filter Kota, Dropdown Sortir) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-2xs">
        <form method="GET" action="{{ route('admin.lapangan') }}" id="filter-venue-form" class="flex flex-wrap items-center gap-3">
            <!-- 1. Search Box -->
            <div class="relative flex-1 min-w-[220px] sm:max-w-xs">
                <input type="text" name="cari" value="{{ $cari }}" placeholder="Cari nama lapangan, GOR, atau kota..."
                       class="w-full pl-9 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 shadow-2xs transition-all">
                <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                @if(!empty($cari))
                    <a href="{{ route('admin.lapangan', array_merge(request()->except('cari'), ['page' => 1])) }}" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <i class="ri-close-circle-fill text-sm"></i>
                    </a>
                @endif
            </div>

            <!-- 2. Filter Cabang Olahraga -->
            <div class="relative min-w-[150px]">
                <select name="kategori" onchange="document.getElementById('filter-venue-form').submit()"
                        class="w-full pl-3.5 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 appearance-none cursor-pointer shadow-2xs">
                    <option value="">Semua Cabang</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $kategoriId == $cat->id ? 'selected' : '' }}>
                            {{ $cat->nama }}
                        </option>
                    @endforeach
                </select>
                <i class="ri-arrow-down-s-line absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
            </div>

            <!-- 3. Filter Kota -->
            <div class="relative min-w-[130px]">
                <select name="kota" onchange="document.getElementById('filter-venue-form').submit()"
                        class="w-full pl-3.5 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 appearance-none cursor-pointer shadow-2xs">
                    <option value="">Semua Kota</option>
                    @foreach($cities as $city)
                        <option value="{{ $city }}" {{ $kotaFilter == $city ? 'selected' : '' }}>
                            {{ $city }}
                        </option>
                    @endforeach
                </select>
                <i class="ri-arrow-down-s-line absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
            </div>

            <!-- 4. Dropdown Sortir (Populer / Terbaru / Harga) -->
            <div class="relative min-w-[140px]">
                <select name="sort" onchange="document.getElementById('filter-venue-form').submit()"
                        class="w-full pl-3.5 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 appearance-none cursor-pointer shadow-2xs">
                    <option value="populer" {{ $sort === 'populer' ? 'selected' : '' }}>Populer</option>
                    <option value="nama_asc" {{ $sort === 'nama_asc' ? 'selected' : '' }}>Nama GOR (A–Z)</option>
                    <option value="harga_asc" {{ $sort === 'harga_asc' ? 'selected' : '' }}>Tarif Terendah</option>
                    <option value="harga_desc" {{ $sort === 'harga_desc' ? 'selected' : '' }}>Tarif Tertinggi</option>
                </select>
                <i class="ri-arrow-down-s-line absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
            </div>

            <!-- Reset Filter jika ada query aktif -->
            @if(!empty($cari) || !empty($kategoriId) || !empty($kotaFilter) || $sort !== 'populer')
                <a href="{{ route('admin.lapangan') }}" class="text-xs font-semibold text-slate-500 hover:text-[#EB2F33] transition-colors ml-auto flex items-center gap-1">
                    <i class="ri-refresh-line"></i>
                    <span>Reset Filter</span>
                </a>
            @endif
        </form>

        <!-- Baris Checkbox Pilih Semua Venue untuk Hapus Massal -->
        @if($venuesCollection->count() > 0)
            <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" id="check-all-venues" onchange="toggleSelectAllVenues(this)"
                           class="w-4 h-4 rounded text-[#2C99D6] focus:ring-[#2C99D6] cursor-pointer">
                    <span class="text-xs font-bold text-slate-700">Pilih Semua Venue (Hapus Massal)</span>
                </label>
                <span class="text-[11px] text-slate-400">Centang venue untuk menghapus beberapa sekaligus</span>
            </div>
        @endif
    </div>

    <!-- Grid Card Venue (Sesuai Wireframe Garés Admin — Lapangan & Tarif.png) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($venuesCollection as $venue)
            <div class="bg-white rounded-3xl border border-slate-200/90 overflow-hidden shadow-2xs hover:shadow-md hover:border-[#2C99D6]/40 transition-all flex flex-col justify-between group relative">
                <!-- Bagian Atas: Thumbnail & Badge -->
                <div>
                    <div class="relative h-48 bg-slate-100 overflow-hidden">
                        <img src="{{ $venue->foto_thumbnail ?: 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=600&auto=format&fit=crop&q=80' }}"
                             alt="{{ $venue->nama_gor }}"
                         loading="lazy" decoding="async"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">

                        <!-- Checkbox Select One di Pojok Kiri Atas -->
                        <div class="absolute top-3 left-3 z-10">
                            <input type="checkbox" value="{{ $venue->gor_kode }}" onchange="updateSelectedVenuesBar()"
                                   class="venue-cb w-5 h-5 rounded-md text-[#2C99D6] focus:ring-[#2C99D6] cursor-pointer bg-white shadow-md border-2 border-white">
                        </div>

                        <!-- Badge Status -->
                        <div class="absolute top-3 left-10">
                            @if($venue->status === 'aktif')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-500 text-white shadow-sm">
                                    Aktif
                                </span>
                            @elseif($venue->status === 'maintenance')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-500 text-white shadow-sm">
                                    Maintenance
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-500 text-white shadow-sm">
                                    Nonaktif
                                </span>
                            @endif
                        </div>

                        <!-- Badge Jumlah Court -->
                        <div class="absolute top-3 right-3">
                            <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-slate-900/70 text-white backdrop-blur-xs shadow-sm flex items-center gap-1">
                                <i class="ri-building-line text-xs text-[#2C99D6]"></i>
                                <span>{{ $venue->total_court }} Court</span>
                            </span>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-5 space-y-3">
                        <!-- Rating & Cabang Olahraga -->
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($venue->sports->take(2) as $sport)
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-[#2C99D6] border border-sky-100">
                                        {{ $sport }}
                                    </span>
                                @endforeach
                                @if($venue->sports->count() > 2)
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">
                                        +{{ $venue->sports->count() - 2 }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-1 text-xs font-bold text-amber-500 shrink-0">
                                <i class="ri-star-fill text-amber-400"></i>
                                <span class="text-slate-800">{{ number_format($venue->rating, 1) }}</span>
                            </div>
                        </div>

                        <!-- Nama GOR & Lokasi Kota -->
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 group-hover:text-[#2C99D6] transition-colors line-clamp-1">
                                {{ $venue->nama_gor }}
                            </h3>
                            <p class="text-xs text-slate-500 flex items-center gap-1 mt-1 truncate">
                                <i class="ri-map-pin-2-line text-[#2C99D6]"></i>
                                <span>{{ $venue->kota }} • {{ $venue->alamat }}</span>
                            </p>
                        </div>

                        <!-- Info Tarif Mulai / Sesi -->
                        <div class="pt-2 border-t border-slate-100">
                            <p class="text-xs text-slate-400 font-medium">Tarif Sesi:</p>
                            <p class="text-sm font-extrabold text-slate-900 mt-0.5">
                                <span class="text-[#2C99D6]">Mulai Rp {{ number_format($venue->min_tarif, 0, ',', '.') }}</span>
                                <span class="text-xs font-normal text-slate-400"> / sesi</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Card Footer: Tombol Edit & Hapus (Sesuai Wireframe) -->
                <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between gap-3">
                    <span class="font-mono text-[11px] font-semibold text-slate-400">{{ $venue->gor_kode }}</span>

                    <div class="flex items-center gap-2">
                        <!-- Tombol Edit -->
                        <a href="{{ route('admin.lapangan.edit', $venue->gor_kode) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition-colors">
                            <i class="ri-edit-line text-sm text-[#2C99D6]"></i>
                            <span>Edit</span>
                        </a>

                        <!-- Tombol Hapus -->
                        <button type="button" onclick="confirmDeleteVenue('{{ $venue->gor_kode }}', '{{ addslashes($venue->nama_gor) }}', {{ $venue->total_court }})"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-[#EB2F33] font-bold text-xs border border-red-100 transition-colors cursor-pointer">
                            <i class="ri-delete-bin-line text-sm"></i>
                            <span>Hapus</span>
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center bg-white rounded-3xl border border-slate-200/90 shadow-2xs p-8">
                <div class="w-16 h-16 rounded-3xl bg-sky-50 text-[#2C99D6] mx-auto flex items-center justify-center text-3xl shadow-inner mb-4">
                    <i class="ri-building-line"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800">Belum Ada GOR atau Lapangan Terdaftar</h3>
                <p class="text-xs sm:text-sm text-slate-400 mt-1 max-w-md mx-auto">
                    Mulai tambahkan venue olahraga baru beserta spesifikasi court, fasilitas, dan jadwal tarifnya.
                </p>
                <div class="mt-5 flex items-center justify-center gap-3">
                    <a href="{{ route('admin.lapangan.create') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-[#2C99D6] hover:bg-[#2380b5] text-white font-bold text-xs sm:text-sm shadow-md shadow-sky-200 transition-all cursor-pointer">
                        <i class="ri-add-line text-base"></i>
                        <span>Tambah Lapangan Sekarang</span>
                    </a>
                    @if(!empty($cari) || !empty($kategoriId) || !empty($kotaFilter))
                        <a href="{{ route('admin.lapangan') }}" class="px-4 py-2.5 rounded-2xl border border-slate-200 text-slate-600 font-bold text-xs hover:bg-slate-50 transition-colors">
                            Reset Filter Pencarian
                        </a>
                    @endif
                </div>
            </div>
        @endforelse
    </div>

</div>

<!-- Modal Konfirmasi Hapus GOR -->
<div id="modal-delete-venue" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#EB2F33] flex items-center justify-center text-2xl mx-auto">
            <i class="ri-error-warning-line"></i>
        </div>

        <div class="text-center space-y-1.5">
            <h3 class="text-base font-bold text-slate-900">Konfirmasi Hapus GOR</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Apakah Anda yakin ingin menghapus <span id="del-venue-name" class="font-bold text-slate-800"></span>?
                <br>
                <span class="text-[#EB2F33] font-medium">Seluruh <span id="del-venue-courts"></span> court dan jadwal tarif di bawah GOR ini akan ikut terhapus.</span>
            </p>
        </div>

        <form id="form-delete-venue" method="POST" action="" class="flex items-center justify-center gap-3 pt-2">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteVenueModal()"
                    class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                Batal
            </button>
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-red-700 text-white text-xs font-bold shadow-md shadow-red-200 transition-colors cursor-pointer">
                Ya, Hapus GOR
            </button>
        </form>
    </div>
</div>

<!-- Floating Bar Hapus Massal Venue -->
<div id="floating-batch-venues-bar" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-50 w-full max-w-lg px-4">
    <div class="bg-slate-900/90 text-white backdrop-blur-md p-4 rounded-3xl shadow-2xl border border-white/20 flex items-center justify-between gap-4 animate-fade-in">
        <div>
            <p class="text-xs text-sky-200 font-semibold"><span id="selected-venues-count">0</span> Venue Terpilih</p>
            <p class="text-[11px] text-slate-300">Siap dihapus secara bersamaan</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="cancelBatchVenues()" class="px-3.5 py-2 rounded-xl border border-white/30 hover:bg-white/10 text-white font-bold text-xs transition-colors cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="openBatchDeleteVenuesModal()" class="px-4 py-2 rounded-xl bg-[#EB2F33] hover:bg-red-700 active:scale-95 text-white font-bold text-xs tracking-wide shadow-md shadow-red-600 transition-all cursor-pointer">
                Hapus Terpilih
            </button>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Massal Venue -->
<div id="modal-batch-delete-venues" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#EB2F33] flex items-center justify-center text-2xl mx-auto">
            <i class="ri-delete-bin-2-line"></i>
        </div>

        <div class="text-center space-y-1.5">
            <h3 class="text-base font-bold text-slate-900">Konfirmasi Hapus Massal Venue</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Anda memilih <span id="batch-del-venue-count" class="font-bold text-[#EB2F33]">0</span> venue untuk dihapus.
                <br>
                <span class="text-[#EB2F33] font-medium">Seluruh data court, tarif, dan jadwal terkait dari venue terpilih akan dihapus secara permanen.</span>
            </p>
        </div>

        <form id="form-batch-delete-venues" method="POST" action="{{ route('admin.lapangan.destroy_massal') }}" class="space-y-4">
            @csrf
            @method('DELETE')
            <div id="batch-venue-hidden-inputs"></div>

            <div class="flex items-center justify-center gap-3 pt-2">
                <button type="button" onclick="closeBatchDeleteVenuesModal()"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-red-700 text-white text-xs font-bold shadow-md shadow-red-200 transition-colors cursor-pointer">
                    Ya, Hapus Semua Terpilih
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function confirmDeleteVenue(gorKode, namaGor, totalCourt) {
        const modal = document.getElementById('modal-delete-venue');
        const form = document.getElementById('form-delete-venue');
        const nameSpan = document.getElementById('del-venue-name');
        const courtsSpan = document.getElementById('del-venue-courts');

        if (!modal || !form) return;

        form.action = `/admin/lapangan/${encodeURIComponent(gorKode)}`;
        nameSpan.innerText = namaGor + ' (' + gorKode + ')';
        courtsSpan.innerText = totalCourt;

        modal.classList.remove('hidden');
    }

    function closeDeleteVenueModal() {
        const modal = document.getElementById('modal-delete-venue');
        if (modal) modal.classList.add('hidden');
    }

    function toggleSelectAllVenues(master) {
        const checkboxes = document.querySelectorAll('.venue-cb');
        checkboxes.forEach(cb => {
            cb.checked = master.checked;
        });
        updateSelectedVenuesBar();
    }

    function updateSelectedVenuesBar() {
        const selected = document.querySelectorAll('.venue-cb:checked');
        const bar = document.getElementById('floating-batch-venues-bar');
        const countSpan = document.getElementById('selected-venues-count');
        const master = document.getElementById('check-all-venues');
        const all = document.querySelectorAll('.venue-cb');

        if (countSpan) countSpan.innerText = selected.length;
        if (bar) {
            if (selected.length > 0) {
                bar.classList.remove('hidden');
            } else {
                bar.classList.add('hidden');
            }
        }
        if (master && all.length > 0) {
            master.checked = (selected.length === all.length);
        }
    }

    function cancelBatchVenues() {
        const checkboxes = document.querySelectorAll('.venue-cb');
        checkboxes.forEach(cb => cb.checked = false);
        const master = document.getElementById('check-all-venues');
        if (master) master.checked = false;
        updateSelectedVenuesBar();
    }

    function openBatchDeleteVenuesModal() {
        const selected = document.querySelectorAll('.venue-cb:checked');
        if (selected.length === 0) return;

        const modal = document.getElementById('modal-batch-delete-venues');
        const countSpan = document.getElementById('batch-del-venue-count');
        const container = document.getElementById('batch-venue-hidden-inputs');

        if (countSpan) countSpan.innerText = selected.length;
        if (container) {
            container.innerHTML = '';
            selected.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_gor_kodes[]';
                input.value = cb.value;
                container.appendChild(input);
            });
        }

        if (modal) modal.classList.remove('hidden');
    }

    function closeBatchDeleteVenuesModal() {
        const modal = document.getElementById('modal-batch-delete-venues');
        if (modal) modal.classList.add('hidden');
    }
</script>
@endpush
@endsection
