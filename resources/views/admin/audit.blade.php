@extends('layouts.admin')

@section('title', 'Audit Log — Admin Garés')
@section('page_title', 'Audit Log')
@section('page_subtitle', 'Riwayat aktivitas sistem yang ringkas dan terpaginasi.')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Audit Log</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Riwayat aktivitas sistem yang ringkas dan terpaginasi.</p>
    </div>

    <!-- Filter Bar Card (Single Horizontal Row) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:px-5 sm:py-3 shadow-sm">
        <form method="GET" action="{{ route('admin.audit') }}" id="auditFilterForm" class="flex flex-col md:flex-row items-center gap-3">
            <!-- Search Input -->
            <div class="relative flex-1 w-full">
                <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                <input type="text"
                       name="cari"
                       value="{{ $cari }}"
                       placeholder="Cari user atau keterangan..."
                       class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] transition">
            </div>

            <div class="flex items-center gap-2.5 w-full md:w-auto shrink-0 flex-wrap sm:flex-nowrap">
                <!-- Sorting Dropdown (Terbaru / Terlama) -->
                <select name="urutan" onchange="document.getElementById('auditFilterForm').submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-white focus:outline-none focus:border-[#2C99D6] transition cursor-pointer">
                    <option value="terbaru" {{ $urutan === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                    <option value="terlama" {{ $urutan === 'terlama' ? 'selected' : '' }}>Terlama</option>
                </select>

                <!-- Tanggal Filter -->
                <input type="date"
                       name="tanggal"
                       value="{{ $tanggalFilter }}"
                       onchange="document.getElementById('auditFilterForm').submit()"
                       class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 bg-white focus:outline-none focus:border-[#2C99D6] transition cursor-pointer">

                <!-- Role Filter -->
                <select name="role" onchange="document.getElementById('auditFilterForm').submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-white focus:outline-none focus:border-[#2C99D6] transition cursor-pointer">
                    <option value="semua" {{ $roleFilter === 'semua' || empty($roleFilter) ? 'selected' : '' }}>Semua Role</option>
                    <option value="admin" {{ $roleFilter === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="petugas" {{ $roleFilter === 'petugas' ? 'selected' : '' }}>Petugas</option>
                    <option value="penyewa" {{ $roleFilter === 'penyewa' ? 'selected' : '' }}>Penyewa</option>
                </select>

                <!-- Reset Button if filtered -->
                @if(!empty($cari) || !empty($tanggalFilter) || ($roleFilter !== 'semua' && !empty($roleFilter)) || $urutan === 'terlama')
                    <a href="{{ route('admin.audit') }}" title="Reset Filter" class="p-2 rounded-xl border border-slate-200 text-slate-400 hover:text-red-500 hover:border-red-200 transition text-sm">
                        <i class="ri-refresh-line"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-3xl overflow-hidden border border-slate-200/90 shadow-sm">
        <div class="responsive-table overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-slate-400 font-bold uppercase text-[11px] tracking-wider">
                        <th class="py-4 px-4 w-10 text-center">
                            <input type="checkbox" id="check-all-audit" onchange="toggleSelectAllLogs(this)"
                                   class="w-4 h-4 rounded text-[#2C99D6] focus:ring-[#2C99D6] cursor-pointer">
                        </th>
                        <th class="py-4 px-6 w-36">Waktu</th>
                        <th class="py-4 px-6 w-56">User</th>
                        <th class="py-4 px-6 w-32">Aksi</th>
                        <th class="py-4 px-6">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($logs as $log)
                        @php
                            $a = strtoupper($log->aksi);
                            if (str_contains($a, 'HAPUS') || str_contains($a, 'BATAL') || str_contains($a, 'DELETE') || str_contains($a, 'REJECT')) {
                                $badgeLabel = 'Hapus';
                                $badgeClass = 'bg-red-50 text-[#EB2F33] border border-red-100';
                            } elseif (str_contains($a, 'TAMBAH') || str_contains($a, 'CREATE') || str_contains($a, 'STORE')) {
                                $badgeLabel = 'Tambah';
                                $badgeClass = 'bg-emerald-50 text-emerald-700 border border-emerald-100';
                            } elseif (str_contains($a, 'UBAH') || str_contains($a, 'UPDATE') || str_contains($a, 'EDIT')) {
                                $badgeLabel = 'Ubah';
                                $badgeClass = 'bg-amber-50 text-amber-700 border border-amber-100';
                            } elseif (str_contains($a, 'KONFIRMASI') || str_contains($a, 'SCAN') || str_contains($a, 'BAYAR')) {
                                $badgeLabel = 'Konfirmasi';
                                $badgeClass = 'bg-sky-50 text-[#2C99D6] border border-sky-100';
                            } elseif (str_contains($a, 'BOOKING') || str_contains($a, 'RESERVASI')) {
                                $badgeLabel = 'Booking';
                                $badgeClass = 'bg-teal-50 text-teal-700 border border-teal-100';
                            } else {
                                $badgeLabel = ucwords(strtolower(str_replace('_', ' ', $log->aksi)));
                                $badgeClass = 'bg-slate-100 text-slate-700 border border-slate-200';
                            }

                            // Format Waktu: "27 Nov 10:42"
                            $formattedTime = $log->created_at ? $log->created_at->format('d M H:i') : '-';
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-4 px-4 w-10 text-center">
                                <input type="checkbox" value="{{ $log->id }}" onchange="updateSelectedLogsBar()"
                                       class="log-cb w-4 h-4 rounded text-[#2C99D6] focus:ring-[#2C99D6] cursor-pointer">
                            </td>
                            <!-- Waktu -->
                            <td class="py-4 px-6 font-mono text-xs text-slate-500 whitespace-nowrap">
                                {{ $formattedTime }}
                            </td>

                            <!-- User & Role Badge -->
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-bold text-slate-900">
                                        {{ $log->user->nama ?? 'Sistem / Tamu' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600">
                                        {{ ucfirst($log->role ?? 'Sistem') }}
                                    </span>
                                </div>
                            </td>

                            <!-- Aksi Pill -->
                            <td class="py-4 px-6">
                                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ $badgeClass }}">
                                    {{ $badgeLabel }}
                                </span>
                            </td>

                            <!-- Keterangan -->
                            <td class="py-4 px-6 text-xs text-slate-700 leading-relaxed">
                                {{ $log->keterangan }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400 text-xs">
                                Tidak ada rekaman audit log yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination & Summary Bar (LIMIT 20) -->
        <div class="px-6 py-4 bg-white border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-500">
            <div>
                Menampilkan <span class="font-bold text-slate-800">{{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-800">{{ $logs->total() }}</span> aktivitas <span class="text-slate-400">(LIMIT 20)</span>
            </div>

            <!-- Custom Clean Pagination Buttons -->
            <div class="flex items-center gap-2">
                @if($logs->onFirstPage())
                    <span class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-300 font-semibold cursor-not-allowed">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $logs->previousPageUrl() }}" class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-semibold shadow-sm transition">
                        Sebelumnya
                    </a>
                @endif

                @if($logs->hasMorePages())
                    <a href="{{ $logs->nextPageUrl() }}" class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-semibold shadow-sm transition">
                        Berikutnya
                    </a>
                @else
                    <span class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-300 font-semibold cursor-not-allowed">
                        Berikutnya
                    </span>
                @endif
            </div>
        </div>
    </div>

</div>

<!-- Floating Bar Hapus Massal Audit Log -->
<div id="floating-batch-audit-bar" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-50 w-full max-w-lg px-4">
    <div class="bg-slate-900/90 text-white backdrop-blur-md p-4 rounded-3xl shadow-2xl border border-white/20 flex items-center justify-between gap-4 animate-fade-in">
        <div>
            <p class="text-xs text-sky-200 font-semibold"><span id="selected-logs-count">0</span> Log Terpilih</p>
            <p class="text-[11px] text-slate-300">Siap dihapus dari riwayat audit</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="cancelBatchLogs()" class="px-3.5 py-2 rounded-xl border border-white/30 hover:bg-white/10 text-white font-bold text-xs transition-colors cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="openBatchDeleteAuditModal()" class="px-4 py-2 rounded-xl bg-[#EB2F33] hover:bg-red-700 active:scale-95 text-white font-bold text-xs tracking-wide shadow-md shadow-red-600 transition-all cursor-pointer">
                Hapus Terpilih
            </button>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Massal Audit Log -->
<div id="modal-batch-delete-audit" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs animate-fade-in">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-slate-200 space-y-5">
        <div class="w-12 h-12 rounded-2xl bg-red-50 text-[#EB2F33] flex items-center justify-center text-2xl mx-auto">
            <i class="ri-delete-bin-2-line"></i>
        </div>

        <div class="text-center space-y-1.5">
            <h3 class="text-base font-bold text-slate-900">Konfirmasi Hapus Massal Audit Log</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Anda memilih <span id="batch-del-log-count" class="font-bold text-[#EB2F33]">0</span> baris log untuk dihapus.
                <br>
                <span class="text-[#EB2F33] font-medium">Data riwayat audit yang dihapus tidak dapat dipulihkan kembali.</span>
            </p>
        </div>

        <form id="form-batch-delete-audit" method="POST" action="{{ route('admin.audit.destroy_massal') }}" class="space-y-4">
            @csrf
            @method('DELETE')
            <div id="batch-log-hidden-inputs"></div>

            <div class="flex items-center justify-center gap-3 pt-2">
                <button type="button" onclick="closeBatchDeleteAuditModal()"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#EB2F33] hover:bg-red-700 text-white text-xs font-bold shadow-md shadow-red-200 transition-colors cursor-pointer">
                    Ya, Hapus Log Terpilih
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function toggleSelectAllLogs(master) {
        const checkboxes = document.querySelectorAll('.log-cb');
        checkboxes.forEach(cb => {
            cb.checked = master.checked;
        });
        updateSelectedLogsBar();
    }

    function updateSelectedLogsBar() {
        const selected = document.querySelectorAll('.log-cb:checked');
        const bar = document.getElementById('floating-batch-audit-bar');
        const countSpan = document.getElementById('selected-logs-count');
        const master = document.getElementById('check-all-audit');
        const all = document.querySelectorAll('.log-cb');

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

    function cancelBatchLogs() {
        const checkboxes = document.querySelectorAll('.log-cb');
        checkboxes.forEach(cb => cb.checked = false);
        const master = document.getElementById('check-all-audit');
        if (master) master.checked = false;
        updateSelectedLogsBar();
    }

    function openBatchDeleteAuditModal() {
        const selected = document.querySelectorAll('.log-cb:checked');
        if (selected.length === 0) return;

        const modal = document.getElementById('modal-batch-delete-audit');
        const countSpan = document.getElementById('batch-del-log-count');
        const container = document.getElementById('batch-log-hidden-inputs');

        if (countSpan) countSpan.innerText = selected.length;
        if (container) {
            container.innerHTML = '';
            selected.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_log_ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });
        }

        if (modal) modal.classList.remove('hidden');
    }

    function closeBatchDeleteAuditModal() {
        const modal = document.getElementById('modal-batch-delete-audit');
        if (modal) modal.classList.add('hidden');
    }
</script>
@endpush
@endsection
