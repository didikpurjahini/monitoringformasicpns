<?php

namespace App\Console\Commands;

use App\Models\SyncRun;
use App\Services\SscasnService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SyncSscasnFormations extends Command
{
    protected $signature = 'sscasn:sync';

    protected $description =
        'Mengambil data formasi CPNS dari API SSCASN BKN';

    public function handle(SscasnService $service): int
    {
        $eventId = config('services.sscasn.event_id');

        if (!$eventId) {
            $this->error('SSCASN_EVENT_ID belum dikonfigurasi.');

            return self::FAILURE;
        }

        $run = SyncRun::create([
            'event_id' => $eventId,
            'status' => 'running',
            'records_received' => 0,
            'started_at' => now(),
        ]);

        $disk = Storage::disk('local');

        $filename = sprintf(
            'sscasn/%s/%s.json',
            $eventId,
            now()->format('Ymd_His') . '_' . Str::random(6)
        );

        $partialFilename = $filename . '.part';

        $absolutePath = $disk->path($filename);
        $partialPath = $disk->path($partialFilename);

        try {
            $this->info('======================================');
            $this->info('      SINKRONISASI DATA SSCASN');
            $this->info('======================================');

            // 1. Mengambil daftar event
            $this->info('Mengambil daftar event BKN...');

            $events = $service->getEvents();

            $this->info(
                'Event berhasil diterima: ' . count($events)
            );

            // 2. Membuat direktori penyimpanan
            $this->info('Menyiapkan direktori penyimpanan...');

            $disk->makeDirectory(dirname($filename));

            if (!is_dir(dirname($absolutePath))) {
                throw new RuntimeException(
                    'Direktori penyimpanan gagal dibuat.'
                );
            }

            // 3. Download langsung ke file
            $this->info('Mengunduh seluruh data formasi...');
            $this->warn(
                'Ukuran data cukup besar. Proses ini mungkin membutuhkan waktu beberapa menit.'
            );

            $result = $service->downloadFormations(
                $eventId,
                $partialPath
            );

            // 4. Pastikan file hasil download tersedia
            if (!file_exists($partialPath)) {
                throw new RuntimeException(
                    'File hasil download tidak ditemukan.'
                );
            }

            $fileSize = filesize($partialPath);

            if ($fileSize === false || $fileSize <= 0) {
                throw new RuntimeException(
                    'File hasil download kosong atau tidak valid.'
                );
            }

            // 5. Pindahkan file sementara menjadi file final
            if (!rename($partialPath, $absolutePath)) {
                throw new RuntimeException(
                    'Gagal memindahkan file hasil download.'
                );
            }

            // 6. Hitung checksum file
            $sha256 = hash_file('sha256', $absolutePath);

            if ($sha256 === false) {
                throw new RuntimeException(
                    'Gagal menghitung SHA-256 file.'
                );
            }

            // 7. Simpan hasil sinkronisasi
            $run->update([
                'status' => 'success',

                // Jumlah record belum dihitung.
                // Akan dihitung pada proses parsing/import JSON.
                'records_received' => 0,

                'payload_path' => $filename,
                'payload_sha256' => $sha256,
                'finished_at' => now(),
            ]);

            // 8. Informasi hasil
            $this->newLine();

            $this->info('======================================');
            $this->info('       DOWNLOAD BERHASIL');
            $this->info('======================================');

            $this->line('Event ID     : ' . $eventId);

            $this->line(
                'Ukuran file  : ' . $this->formatBytes($fileSize)
            );

            $this->line(
                'Content-Type : ' .
                ($result['content_type'] ?? 'Tidak diketahui')
            );

            $this->line('SHA-256      : ' . $sha256);

            $this->line(
                'Lokasi file  : ' . $absolutePath
            );

            $this->line(
                'Sync Run ID  : ' . $run->id
            );

            $this->newLine();

            $this->info(
                'Data berhasil diunduh dan disimpan.'
            );

            $this->comment(
                'Tahap berikutnya: parsing JSON dan import data formasi ke database.'
            );

            return self::SUCCESS;

        } catch (Throwable $e) {

            // Hapus file sementara jika proses gagal
            if (file_exists($partialPath)) {
                @unlink($partialPath);
            }

            // Tandai sinkronisasi gagal
            $run->update([
                'status' => 'failed',
                'error_message' => mb_substr(
                    $e->getMessage(),
                    0,
                    60000
                ),
                'finished_at' => now(),
            ]);

            report($e);

            $this->newLine();
            $this->error('Sinkronisasi gagal!');
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Format ukuran file agar mudah dibaca.
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $size = $bytes;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 2) . ' ' . $units[$unit];
    }
}
