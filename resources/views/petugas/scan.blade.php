@extends('layouts.petugas')

@section('title', 'Scan E-Ticket — Petugas Garés')
@section('page_title', 'Scan & Verifikasi E-Ticket')
@section('page_subtitle', 'Pindai barcode e-ticket penyewa dengan kamera atau masukkan kode tiket secara manual.')

@section('content')
<div class="space-y-6">

    <!-- Layout Dua Kolom Sesuai Desain Stitch -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- ========================================================= -->
        <!-- KOLOM KIRI: SCANNER FRAME & KAMERA (lg:col-span-6)        -->
        <!-- ========================================================= -->
        <div class="lg:col-span-6 bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs flex flex-col items-center justify-between min-h-[460px]">
            <!-- Viewfinder Scanner Frame -->
            <div id="scanner-viewfinder" class="w-full aspect-square max-w-[340px] rounded-2xl relative bg-slate-100 flex items-center justify-center overflow-hidden border border-slate-200/80 shadow-inner">
                <!-- 4 Aksen Sudut Biru (Corner Accents) Sesuai Wireframe -->
                <div class="absolute top-3.5 left-3.5 w-8 h-8 border-t-4 border-l-4 border-[#2C99D6] rounded-tl-xl pointer-events-none z-10"></div>
                <div class="absolute top-3.5 right-3.5 w-8 h-8 border-t-4 border-r-4 border-[#2C99D6] rounded-tr-xl pointer-events-none z-10"></div>
                <div class="absolute bottom-3.5 left-3.5 w-8 h-8 border-b-4 border-l-4 border-[#2C99D6] rounded-bl-xl pointer-events-none z-10"></div>
                <div class="absolute bottom-3.5 right-3.5 w-8 h-8 border-b-4 border-r-4 border-[#2C99D6] rounded-br-xl pointer-events-none z-10"></div>

                <!-- Placeholder Sebelum Kamera Aktif -->
                <div id="camera-placeholder" class="text-center p-6 flex flex-col items-center justify-center">
                    <div class="w-14 h-14 rounded-2xl bg-white border border-slate-200 text-[#2C99D6] flex items-center justify-center text-2xl shadow-2xs mb-3">
                        <i class="ri-camera-lens-line"></i>
                    </div>
                    <p class="text-xs text-slate-500 font-medium max-w-[210px] leading-relaxed">
                        Kamera siap diaktifkan untuk memindai QR / Barcode E-Ticket
                    </p>
                </div>

                <!-- Video Preview Kamera Langsung -->
                <video id="scanner-video" playsinline muted autoplay class="hidden absolute inset-0 w-full h-full object-cover"></video>

                <!-- Animasi Laser Garis Pindai -->
                <div id="scanner-laser" class="hidden absolute inset-x-6 h-0.5 bg-[#2C99D6] shadow-[0_0_12px_#2C99D6] animate-pulse z-10"></div>

                <!-- Canvas Tersembunyi untuk Frame Sampling -->
                <canvas id="scanner-canvas" class="hidden"></canvas>
            </div>

            <!-- Pesan Status Kamera / Fallback -->
            <div id="camera-status-msg" class="w-full text-center text-xs text-slate-400 mt-4 min-h-[20px]">
                Klik "Aktifkan Kamera" untuk mulai memindai.
            </div>

            <!-- Tombol Bar Bawah (Aktifkan Kamera & Ganti Kamera) -->
            <div class="flex items-center gap-3 w-full justify-center mt-4 pt-4 border-t border-slate-100">
                <!-- Tombol Aktifkan Kamera -->
                <button type="button" id="btn-toggle-camera" onclick="toggleCamera()"
                        class="px-5 py-2.5 rounded-xl bg-[#0F5B85] hover:bg-[#0c4b6e] text-white font-bold text-xs tracking-wide shadow-2xs transition-all flex items-center gap-2 cursor-pointer">
                    <i class="ri-video-on-line text-base" id="icon-toggle-camera"></i>
                    <span id="label-toggle-camera">Aktifkan Kamera</span>
                </button>

                <!-- Tombol Ganti Kamera -->
                <button type="button" id="btn-switch-camera" onclick="switchCamera()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition-colors flex items-center gap-1.5 cursor-pointer">
                    <i class="ri-camera-switch-line text-base text-slate-500"></i>
                    <span>Ganti Kamera</span>
                </button>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- KOLOM KANAN: UNGGAH GAMBAR, INPUT MANUAL & HASIL VERIFIKASI -->
        <!-- ========================================================= -->
        <div class="lg:col-span-6 space-y-6">

            <!-- Card 1: Unggah Gambar QR / Barcode E-Ticket -->
            <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-2xs space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Unggah Gambar QR / Barcode</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Pindai dari berkas gambar (PNG, JPG, SVG, WebP) e-ticket penyewa.</p>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-sky-50 text-[#2C99D6] flex items-center justify-center text-lg">
                        <i class="ri-image-add-line"></i>
                    </div>
                </div>

                <!-- Dropzone Area -->
                <div id="dropzone-tiket" onclick="document.getElementById('input-upload-tiket').click()"
                     class="border-2 border-dashed border-slate-200 hover:border-[#2C99D6] hover:bg-sky-50/40 rounded-2xl p-5 text-center cursor-pointer transition-all duration-200 group">
                    <input type="file" id="input-upload-tiket" accept="image/*,.svg" class="hidden" onchange="handleFileUpload(event)">
                    
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-50 group-hover:bg-white text-slate-400 group-hover:text-[#2C99D6] flex items-center justify-center text-2xl transition-colors mb-2.5 shadow-2xs">
                        <i class="ri-qr-scan-line"></i>
                    </div>
                    <p class="text-xs font-bold text-slate-700 group-hover:text-[#2C99D6] transition-colors">
                        Klik untuk memilih berkas gambar atau seret ke sini
                    </p>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Mendukung PNG, JPG, JPEG, SVG, atau WebP
                    </p>
                </div>

                <!-- Status & Preview Berkas -->
                <div id="upload-preview-box" class="hidden p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-medium text-slate-600 truncate max-w-[200px]" id="upload-file-name">-</span>
                        <button type="button" onclick="resetUploadBox()" class="text-slate-400 hover:text-red-500 text-xs">
                            <i class="ri-close-line"></i> Batal
                        </button>
                    </div>
                    <div id="upload-status-text" class="text-[11px] text-slate-500">
                        Memproses gambar...
                    </div>
                </div>
            </div>

            <!-- Card 2: Input Kode Manual -->
            <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-2xs space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Input Kode Manual</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Gunakan bila barcode sulit terbaca kamera maupun gambar.</p>
                </div>

                <form id="form-manual-verify" onsubmit="handleManualSubmit(event)" class="space-y-3 pt-1">
                    <div class="relative">
                        <input type="text" id="manual-kode-input" name="kode" required placeholder="GRS-2611-014"
                               class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm font-mono font-bold tracking-wider text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2C99D6] focus:ring-2 focus:ring-sky-100 uppercase transition-all shadow-2xs">
                    </div>

                    <button type="submit" id="btn-manual-verify"
                            class="w-full py-3 rounded-xl bg-[#0F5B85] hover:bg-[#0c4b6e] active:scale-[0.99] text-white font-bold text-xs sm:text-sm tracking-wide shadow-2xs transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <i class="ri-shield-check-line text-base"></i>
                        <span>Verifikasi E-Ticket</span>
                    </button>
                </form>
            </div>

            <!-- Card 3: Hasil Verifikasi (Sesuai Wireframe Garés — Scan E-Ticket.png) -->
            <div id="card-hasil-verifikasi" class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-2xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Hasil Verifikasi</span>
                    <span id="badge-verifikasi" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500">
                        • Menunggu Verifikasi
                    </span>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400 font-medium">Penyewa</span>
                        <span class="font-bold text-slate-900 text-sm" id="hasil-penyewa">-</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-slate-400 font-medium">Court & Jadwal</span>
                        <span class="font-semibold text-slate-700" id="hasil-court-jadwal">-</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-slate-400 font-medium">Kode Tiket</span>
                        <span class="font-mono font-bold text-[#0F5B85] text-xs" id="hasil-kode-tiket">-</span>
                    </div>
                </div>

                <!-- Notifikasi / Catatan Hasil -->
                <div id="hasil-pesan-box" class="hidden p-3 rounded-xl text-xs font-medium">
                    <!-- Text pesan dari server -->
                </div>
            </div>

        </div>

    </div>

</div>

@push('scripts')
<script>
    let isCameraActive = false;
    let videoStream = null;
    let currentFacingMode = 'environment'; // Kamera belakang default
    let isScanning = false;
    let scanInterval = null;

    // -------------------------------------------------------------
    // Audio Beep Sederhana via Web Audio API (Tanpa Dependensi Eksternal)
    // -------------------------------------------------------------
    function playBeep(success = true) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);

            if (success) {
                osc.frequency.setValueAtTime(800, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(1200, ctx.currentTime + 0.15);
                gain.gain.setValueAtTime(0.15, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.2);
                osc.start(ctx.currentTime);
                osc.stop(ctx.currentTime + 0.2);
            } else {
                osc.frequency.setValueAtTime(300, ctx.currentTime);
                gain.gain.setValueAtTime(0.2, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
                osc.start(ctx.currentTime);
                osc.stop(ctx.currentTime + 0.3);
            }
        } catch (e) {}
    }

    // -------------------------------------------------------------
    // Toggle Kamera (Aktifkan / Matikan)
    // -------------------------------------------------------------
    async function toggleCamera() {
        if (isCameraActive) {
            stopCamera();
        } else {
            await startCamera();
        }
    }

    async function startCamera() {
        const video = document.getElementById('scanner-video');
        const placeholder = document.getElementById('camera-placeholder');
        const laser = document.getElementById('scanner-laser');
        const statusMsg = document.getElementById('camera-status-msg');
        const btnToggle = document.getElementById('btn-toggle-camera');
        const labelToggle = document.getElementById('label-toggle-camera');
        const iconToggle = document.getElementById('icon-toggle-camera');

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            statusMsg.innerHTML = '<span class="text-amber-600 font-semibold">Browser ini tidak mendukung akses kamera langsung. Silakan gunakan Input Kode Manual di sebelah kanan.</span>';
            return;
        }

        try {
            statusMsg.innerText = 'Meminta izin kamera...';
            const constraints = {
                video: {
                    facingMode: { ideal: currentFacingMode },
                    width: { ideal: 640 },
                    height: { ideal: 640 }
                }
            };

            videoStream = await navigator.mediaDevices.getUserMedia(constraints);
            video.srcObject = videoStream;
            await video.play();

            isCameraActive = true;
            placeholder.classList.add('hidden');
            video.classList.remove('hidden');
            laser.classList.remove('hidden');

            statusMsg.innerHTML = '<span class="text-emerald-600 font-semibold flex items-center justify-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Kamera aktif. Arahkan QR / Barcode E-Ticket ke dalam bingkai.</span>';

            btnToggle.classList.remove('bg-[#0F5B85]', 'hover:bg-[#0c4b6e]');
            btnToggle.classList.add('bg-red-600', 'hover:bg-red-700');
            labelToggle.innerText = 'Matikan Kamera';
            iconToggle.className = 'ri-video-off-line text-base';

            startBarcodeScanning();
        } catch (err) {
            console.error('Kamera error:', err);
            statusMsg.innerHTML = '<span class="text-red-500 font-semibold">Izin kamera ditolak atau kamera tidak ditemukan. Gunakan Input Kode Manual di sebelah kanan.</span>';
            stopCamera();
        }
    }

    function stopCamera() {
        if (videoStream) {
            videoStream.getTracks().forEach(track => track.stop());
            videoStream = null;
        }

        const video = document.getElementById('scanner-video');
        const placeholder = document.getElementById('camera-placeholder');
        const laser = document.getElementById('scanner-laser');
        const statusMsg = document.getElementById('camera-status-msg');
        const btnToggle = document.getElementById('btn-toggle-camera');
        const labelToggle = document.getElementById('label-toggle-camera');
        const iconToggle = document.getElementById('icon-toggle-camera');

        isCameraActive = false;
        isScanning = false;
        clearInterval(scanInterval);

        if (video) video.classList.add('hidden');
        if (laser) laser.classList.add('hidden');
        if (placeholder) placeholder.classList.remove('hidden');

        btnToggle.classList.remove('bg-red-600', 'hover:bg-red-700');
        btnToggle.classList.add('bg-[#0F5B85]', 'hover:bg-[#0c4b6e]');
        labelToggle.innerText = 'Aktifkan Kamera';
        iconToggle.className = 'ri-video-on-line text-base';

        statusMsg.innerText = 'Kamera nonaktif. Klik "Aktifkan Kamera" untuk mulai memindai.';
    }

    async function switchCamera() {
        currentFacingMode = (currentFacingMode === 'environment') ? 'user' : 'environment';
        if (isCameraActive) {
            stopCamera();
            await startCamera();
        }
    }

    // -------------------------------------------------------------
    // Deteksi QR / Barcode Loop dari Video Stream
    // -------------------------------------------------------------
    function startBarcodeScanning() {
        isScanning = true;
        const video = document.getElementById('scanner-video');

        // Gunakan BarcodeDetector API jika didukung oleh browser modern
        if ('BarcodeDetector' in window) {
            const barcodeDetector = new BarcodeDetector({
                formats: ['qr_code', 'code_128', 'code_39', 'ean_13', 'data_matrix']
            });

            scanInterval = setInterval(async () => {
                if (!isScanning || !isCameraActive || video.readyState < 2) return;
                try {
                    const barcodes = await barcodeDetector.detect(video);
                    if (barcodes.length > 0) {
                        const code = barcodes[0].rawValue;
                        if (code) {
                            onCodeDetected(code);
                        }
                    }
                } catch (e) {}
            }, 400);
        } else {
            // Fallback scan loop
            const canvas = document.getElementById('scanner-canvas');
            const ctx = canvas.getContext('2d');

            scanInterval = setInterval(() => {
                if (!isScanning || !isCameraActive || video.readyState < 2) return;
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                // Canvas ready for image analysis
            }, 600);
        }
    }

    let lastDetectedCode = '';
    let lastDetectedTime = 0;

    function onCodeDetected(code) {
        const now = Date.now();
        if (code === lastDetectedCode && (now - lastDetectedTime) < 3000) {
            return; // Cegah deteksi berulang dalam 3 detik
        }
        lastDetectedCode = code;
        lastDetectedTime = now;

        playBeep(true);
        verifikasiTiketToServer(code);
    }

    // -------------------------------------------------------------
    // Submit Verifikasi Manual
    // -------------------------------------------------------------
    function handleManualSubmit(e) {
        e.preventDefault();
        const input = document.getElementById('manual-kode-input');
        const code = input.value.trim();
        if (!code) return;

        verifikasiTiketToServer(code);
    }

    // -------------------------------------------------------------
    // Penanganan Unggah Gambar QR / Barcode E-Ticket
    // -------------------------------------------------------------
    async function handleFileUpload(event) {
        const file = event.target.files && event.target.files[0];
        if (!file) return;

        const previewBox = document.getElementById('upload-preview-box');
        const previewFileName = document.getElementById('upload-file-name');
        const uploadStatus = document.getElementById('upload-status-text');

        if (previewBox) previewBox.classList.remove('hidden');
        if (previewFileName) previewFileName.innerText = file.name;
        if (uploadStatus) {
            uploadStatus.innerHTML = '<span class="text-sky-600 font-semibold flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-sky-500 animate-ping"></span> Membaca & mendeteksi barcode dari gambar...</span>';
        }

        // 1. Jika berkas SVG, baca konten teks secara instan
        const isSvg = file.name.toLowerCase().endsWith('.svg') || (file.type && file.type.includes('svg'));
        if (isSvg) {
            try {
                const text = await file.text();
                const match = text.match(/(ETK-[A-Za-z0-9-]+|GRS-[A-Za-z0-9-]+)/i);
                if (match && match[1]) {
                    const kode = match[1].toUpperCase();
                    if (uploadStatus) {
                        uploadStatus.innerHTML = `<span class="text-emerald-600 font-semibold">Barcode terdeteksi: <strong>${kode}</strong></span>`;
                    }
                    verifikasiTiketToServer(kode);
                    return;
                }
            } catch (err) {
                console.warn('Gagal membaca isi berkas SVG:', err);
            }
        }

        // 2. Jika BarcodeDetector API didukung oleh browser
        if ('BarcodeDetector' in window) {
            try {
                const img = new Image();
                const objectUrl = URL.createObjectURL(file);
                img.src = objectUrl;

                await new Promise((resolve, reject) => {
                    img.onload = resolve;
                    img.onerror = reject;
                });

                const detector = new BarcodeDetector({
                    formats: ['qr_code', 'code_128', 'code_39', 'ean_13', 'data_matrix']
                });
                const barcodes = await detector.detect(img);
                URL.revokeObjectURL(objectUrl);

                if (barcodes.length > 0 && barcodes[0].rawValue) {
                    const kode = barcodes[0].rawValue.trim();
                    if (uploadStatus) {
                        uploadStatus.innerHTML = `<span class="text-emerald-600 font-semibold">Barcode terdeteksi: <strong>${kode}</strong></span>`;
                    }
                    verifikasiTiketToServer(kode);
                    return;
                }
            } catch (err) {
                console.warn('BarcodeDetector client gagal:', err);
            }
        }

        // 3. Fallback: Deteksi dari nama file jika mengandung pola kode Garés
        const nameMatch = file.name.match(/(ETK-[A-Za-z0-9-]+|GRS-[A-Za-z0-9-]+)/i);
        if (nameMatch && nameMatch[1]) {
            const kode = nameMatch[1].toUpperCase();
            if (uploadStatus) {
                uploadStatus.innerHTML = `<span class="text-emerald-600 font-semibold">Kode terdeteksi dari berkas: <strong>${kode}</strong></span>`;
            }
            verifikasiTiketToServer(kode);
            return;
        }

        // 4. Kirim berkas gambar ke server backend untuk verifikasi
        if (uploadStatus) {
            uploadStatus.innerHTML = '<span class="text-sky-600 font-semibold">Mengunggah ke server untuk diproses...</span>';
        }
        await uploadFileToServer(file);
    }

    async function uploadFileToServer(file) {
        const uploadStatus = document.getElementById('upload-status-text');
        const formData = new FormData();
        formData.append('gambar_tiket', file);

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const res = await fetch(`{{ route('petugas.scan.verifikasi') }}`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: formData
            });

            const data = await res.json();
            displayHasilVerifikasi(data, file.name);

            if (data.success) {
                playBeep(true);
                if (uploadStatus) {
                    uploadStatus.innerHTML = `<span class="text-emerald-600 font-semibold">Verifikasi sukses: ${data.badge_text}</span>`;
                }
            } else {
                playBeep(false);
                if (uploadStatus) {
                    uploadStatus.innerHTML = `<span class="text-[#EB2F33] font-semibold">${data.message || 'Verifikasi gagal'}</span>`;
                }
            }
        } catch (err) {
            console.error('Error kirim berkas gambar:', err);
            displayHasilVerifikasi({
                success: false,
                status: 'error',
                badge_text: 'Gagal Memproses',
                badge_color: 'red',
                message: 'Terjadi kesalahan sistem saat memproses berkas gambar.'
            }, file.name);
            playBeep(false);
            if (uploadStatus) {
                uploadStatus.innerHTML = '<span class="text-[#EB2F33] font-semibold">Gagal memproses berkas gambar.</span>';
            }
        }
    }

    function resetUploadBox() {
        const input = document.getElementById('input-upload-tiket');
        const previewBox = document.getElementById('upload-preview-box');
        if (input) input.value = '';
        if (previewBox) previewBox.classList.add('hidden');
    }

    // Inisialisasi Drag & Drop pada Dropzone
    document.addEventListener('DOMContentLoaded', () => {
        const dropzone = document.getElementById('dropzone-tiket');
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
            const files = dt && dt.files;
            if (files && files.length > 0) {
                const input = document.getElementById('input-upload-tiket');
                if (input) input.files = files;
                handleFileUpload({ target: { files: files } });
            }
        });
    });

    // -------------------------------------------------------------
    // Request Verifikasi Tiket ke Backend
    // -------------------------------------------------------------
    async function verifikasiTiketToServer(kode) {
        const input = document.getElementById('manual-kode-input');
        if (input && kode) {
            input.value = kode;
        }

        const btnVerify = document.getElementById('btn-manual-verify');
        if (btnVerify) {
            btnVerify.disabled = true;
            btnVerify.classList.add('opacity-75');
        }

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const res = await fetch(`{{ route('petugas.scan.verifikasi') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ kode: kode })
            });

            const data = await res.json();
            displayHasilVerifikasi(data, kode);

            if (data.success) {
                playBeep(true);
            } else {
                playBeep(false);
            }
        } catch (err) {
            console.error('Error verifikasi:', err);
            displayHasilVerifikasi({
                success: false,
                status: 'error',
                badge_text: 'Gagal Terhubung',
                badge_color: 'red',
                message: 'Terjadi kesalahan sistem saat menghubungi server.'
            }, kode);
            playBeep(false);
        } finally {
            if (btnVerify) {
                btnVerify.disabled = false;
                btnVerify.classList.remove('opacity-75');
            }
        }
    }

    // -------------------------------------------------------------
    // Tampilkan Data pada Card Hasil Verifikasi
    // -------------------------------------------------------------
    function displayHasilVerifikasi(data, kodeInput) {
        const badge = document.getElementById('badge-verifikasi');
        const elPenyewa = document.getElementById('hasil-penyewa');
        const elCourtJadwal = document.getElementById('hasil-court-jadwal');
        const elKodeTiket = document.getElementById('hasil-kode-tiket');
        const pesanBox = document.getElementById('hasil-pesan-box');

        // Badge styling
        badge.innerText = data.badge_text || (data.success ? '• Valid • Siap Main' : '• Tidak Valid');
        if (data.badge_color === 'emerald' || data.success) {
            badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800';
        } else if (data.badge_color === 'amber') {
            badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800';
        } else {
            badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-[#EB2F33]';
        }

        elPenyewa.innerText = data.penyewa || '-';
        elCourtJadwal.innerText = data.court_jadwal || '-';
        elKodeTiket.innerText = data.kode_tiket || kodeInput;

        // Pesan Keterangan Box
        pesanBox.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800', 'bg-red-50', 'text-[#EB2F33]', 'bg-amber-50', 'text-amber-800');
        if (data.success) {
            pesanBox.classList.add('bg-emerald-50', 'text-emerald-800');
            pesanBox.innerHTML = `<i class="ri-checkbox-circle-fill text-emerald-500 mr-1.5"></i> ${data.message}`;
        } else if (data.badge_color === 'amber') {
            pesanBox.classList.add('bg-amber-50', 'text-amber-800');
            pesanBox.innerHTML = `<i class="ri-alert-fill text-amber-500 mr-1.5"></i> ${data.message}`;
        } else {
            pesanBox.classList.add('bg-red-50', 'text-[#EB2F33]');
            pesanBox.innerHTML = `<i class="ri-error-warning-fill text-[#EB2F33] mr-1.5"></i> ${data.message}`;
        }
    }
</script>
@endpush
@endsection
