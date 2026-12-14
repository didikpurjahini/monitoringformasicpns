<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class SscasnService
{
    private  $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            config('services.sscasn.base_url'),
            '/'
        );

        if (empty($this->baseUrl)) {
            throw new RuntimeException(
                'SSCASN_API_BASE belum dikonfigurasi.'
            );
        }
    }

    /**
     * HTTP client standar untuk API SSCASN.
     */
    private function client()
    {
                 return Http::withHeaders([
                'Accept' => 'application/json, text/plain, */*',
                'User-Agent' =>
                    'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/147.0.0.0 Safari/537.36',
                'Referer' => 'https://sscasn.bkn.go.id/',
            ])
            ->timeout(
                (int) config('services.sscasn.timeout', 120)
            )
            ->retry(3, 2000);
                }

    /**
     * Mengambil daftar event SSCASN.
     */
    public function getEvents(): array
    {
        $response = $this->client()->get(
            "{$this->baseUrl}/event"
        );

        $response->throw();

        $data = $response->json();

        if (!is_array($data)) {
            throw new RuntimeException(
                'Respons API event bukan JSON array/object yang valid.'
            );
        }

        return $data;
    }

    /**
     * Download seluruh data formasi langsung ke file.
     *
     * Tidak menggunakan response->json() karena ukuran
     * data formasi dapat mencapai puluhan MB.
     *
     * @return array{
     *     size:int,
     *     sha256:string,
     *     content_type:?string
     * }
     */
    public function downloadFormations(
        string $eventId,
        string $destination
    ): array {
        if (empty($eventId)) {
            throw new RuntimeException(
                'Event ID SSCASN tidak boleh kosong.'
            );
        }

        $url = "{$this->baseUrl}/spf/{$eventId}";

        // Pastikan direktori tujuan tersedia.
        $directory = dirname($destination);

        if (!is_dir($directory)) {
            if (!mkdir($directory, 0755, true) && !is_dir($directory)) {
                throw new RuntimeException(
                    'Gagal membuat direktori penyimpanan: ' . $directory
                );
            }
        }

        // Hapus file sementara lama jika ada.
        if (file_exists($destination)) {
            unlink($destination);
        }

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json, text/plain, */*',

                'User-Agent' =>
                    'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/147.0.0.0 Safari/537.36',

                'Referer' => 'https://sscasn.bkn.go.id/',
            ])
            
            ->timeout(900)
            ->sink($destination)
            ->get($url);

            // Periksa HTTP status.
            $response->throw();

            // Pastikan file berhasil dibuat.
            if (
                !file_exists($destination) ||
                filesize($destination) <= 0
            ) {
                throw new RuntimeException(
                    'Download formasi gagal: file kosong atau tidak ditemukan.'
                );
            }

            $size = filesize($destination);
            $sha256 = hash_file('sha256', $destination);

            if ($sha256 === false) {
                throw new RuntimeException(
                    'Gagal menghitung SHA-256 file formasi.'
                );
            }

            return [
                'size' => $size,
                'sha256' => $sha256,
                'content_type' => $response->header('Content-Type'),
            ];

        } catch (\Throwable $e) {

            // Jangan menyimpan file download yang tidak lengkap.
            if (file_exists($destination)) {
                @unlink($destination);
            }

            throw $e;
        }
    }

    /**
     * Fungsi lama tetap dipertahankan jika masih digunakan
     * oleh bagian aplikasi lainnya.
     *
     * Untuk sinkronisasi data besar gunakan downloadFormations().
     */
    public function getFormations(string $eventId): array
    {
        $response = $this->client()->get(
            "{$this->baseUrl}/spf/{$eventId}"
        );

        $response->throw();

        $data = $response->json();

        if (!is_array($data)) {
            throw new RuntimeException(
                'Respons API formasi bukan JSON array/object yang valid.'
            );
        }

        return $data;
    }
}
