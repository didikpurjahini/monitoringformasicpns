<?php

namespace App\Console\Commands;

use App\Services\BknApplicantStatsService;
use App\Models\SyncRun;
use Illuminate\Console\Command;
use Throwable;

class SyncBknApplicantStats extends Command
{
    protected $signature = 'bkn:sync-applicant-stats';
    protected $description = 'Mengambil statistik pelamar per instansi dari API/publikasi BKN dan arsip publik';

    public function handle(BknApplicantStatsService $service)
    {
        $run = SyncRun::create([
            'event_id' => 'BKN-APPLICANT-STATS',
            'status' => 'running',
            'records_received' => 0,
            'started_at' => now(),
        ]);

        $this->info('Memeriksa publikasi resmi BKN dan arsip statistik pelamar...');

        try {
            $result = $service->sync();

            $this->line('Artikel/halaman diperiksa: ' . number_format($result['checked'], 0, ',', '.'));
            $this->line('Snapshot instansi disimpan/diperbarui: ' . number_format($result['saved'], 0, ',', '.'));

            if (!empty($result['captured_at'])) {
                $this->line('Waktu data statistik: ' . $result['captured_at'] . ' WIB');
            }

            if (empty($result['saved'])) {
                $details = !empty($result['errors'])
                    ? ' Detail: ' . implode(' | ', $result['errors'])
                    : '';

                $message = 'Tidak ditemukan tabel statistik instansi yang valid. Tidak ada data pelamar yang disimpan.' . $details;

                $run->update([
                    'status' => 'failed',
                    'records_received' => 0,
                    'finished_at' => now(),
                    'error_message' => mb_substr($message, 0, 60000),
                ]);

                $this->error($message);
                return self::FAILURE;
            }

            $run->update([
                'status' => 'success',
                'records_received' => $result['saved'],
                'finished_at' => now(),
                'error_message' => null,
            ]);

            $sourceType = $result['source_type'] ?? 'unknown';
            $this->info('Sinkronisasi berhasil melalui sumber: ' . $sourceType);

            foreach ($result['sources'] as $source) {
                $this->line('Sumber: ' . $source);
            }

            if ($sourceType === 'archive') {
                $this->warn('Catatan: data berasal dari arsip publik yang merujuk publikasi BKN, bukan endpoint API resmi BKN.');
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            $run->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 60000),
                'finished_at' => now(),
            ]);

            report($e);
            $this->error('Sinkronisasi statistik pelamar gagal: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
