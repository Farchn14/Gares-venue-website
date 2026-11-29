<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CloudinaryService
{
    protected ?string $cloudName;
    protected ?string $apiKey;
    protected ?string $apiSecret;

    public function __construct()
    {
        $this->cloudName = config('services.cloudinary.cloud_name') ?: env('CLOUDINARY_CLOUD_NAME');
        $this->apiKey = config('services.cloudinary.api_key') ?: env('CLOUDINARY_API_KEY');
        $this->apiSecret = config('services.cloudinary.api_secret') ?: env('CLOUDINARY_API_SECRET');
    }

    /**
     * Memeriksa apakah kredensial Cloudinary telah lengkap dikonfigurasi.
     */
    public function isConfigured(): bool
    {
        return !empty($this->cloudName) && !empty($this->apiKey) && !empty($this->apiSecret);
    }

    /**
     * Unggah file gambar ke Cloudinary dengan fallback otomatis ke storage lokal jika gagal atau belum dikonfigurasi.
     *
     * @param UploadedFile|string $file
     * @param string $folder
     * @return string URL gambar (secure_url dari Cloudinary atau public asset url lokal)
     */
    public function upload(UploadedFile|string $file, string $folder = 'venues'): string
    {
        if ($this->isConfigured()) {
            try {
                $url = $this->uploadToCloudinary($file, $folder);
                if ($url) {
                    return $url;
                }
            } catch (\Throwable $e) {
                Log::warning('Unggah ke Cloudinary gagal, beralih ke storage lokal: ' . $e->getMessage());
            }
        }

        // Fallback aman ke storage lokal
        return $this->uploadToLocal($file, $folder);
    }

    /**
     * Unggah langsung ke endpoint REST API Cloudinary.
     */
    protected function uploadToCloudinary(UploadedFile|string $file, string $folder): ?string
    {
        $timestamp = time();
        $paramsToSign = "folder={$folder}&timestamp={$timestamp}";
        $signature = sha1($paramsToSign . $this->apiSecret);

        $endpoint = "https://api.cloudinary.com/v1_1/{$this->cloudName}/image/upload";

        $postData = [
            'timestamp' => $timestamp,
            'folder' => $folder,
            'api_key' => $this->apiKey,
            'signature' => $signature,
        ];

        $request = Http::asMultipart();

        foreach ($postData as $key => $value) {
            $request->attach($key, (string) $value);
        }

        if ($file instanceof UploadedFile) {
            $request->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName());
        } elseif (is_string($file) && file_exists($file)) {
            $request->attach('file', file_get_contents($file), basename($file));
        } else {
            // String URL atau data base64
            $request->attach('file', $file);
        }

        $response = $request->post($endpoint);

        if ($response->successful()) {
            $data = $response->json();
            return $data['secure_url'] ?? null;
        }

        Log::error('Respon gagal dari Cloudinary API: ' . $response->body());
        return null;
    }

    /**
     * Fallback penyimpanan lokal pada disk 'public'.
     */
    protected function uploadToLocal(UploadedFile|string $file, string $folder): string
    {
        if ($file instanceof UploadedFile) {
            $path = $file->store("uploads/{$folder}", 'public');
            return asset('storage/' . $path);
        }

        if (is_string($file) && file_exists($file)) {
            $ext = pathinfo($file, PATHINFO_EXTENSION) ?: 'jpg';
            $filename = "uploads/{$folder}/" . Str::random(40) . ".{$ext}";
            Storage::disk('public')->put($filename, file_get_contents($file));
            return asset('storage/' . $filename);
        }

        // Jika string sudah berupa URL penuh, kembalikan langsung
        return $file;
    }
}
