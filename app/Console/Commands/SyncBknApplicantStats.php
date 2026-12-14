<?php

namespace App\Console\Commands;

use App\Services\BknApplicantStatsService;
use App\Models\SyncRun;
use Illuminate\Console\Command;
use Throwable;

class SyncBknApplicantStats extends Command
{
    protected $signature = 'bkn:sync-applicant-stats';
    protected $description = 'Mengambil statistik pelamar dan submit per instansi dari publikasi resmi BKN';

    public function handle(BknApplicantStatsService $service)
    {
        $run = SyncRun::create([
            'event_id' => 'BKN-APPLICANT-STATS',
            'status' => 'running',
            'records_received' => 0,
            'started_at' => now(),
        ]);

        $this->info('Mencari publikasi statistik pelamar pada situs resmi BKN...');

        try {
            $result = $service->sync();

            $this->line('Artikel diperiksa: ' . number_format($result['checked'], 0, ',', '.'));
            $this->line('Snapshot instansi disimpan/diperbarui: ' . number_format($result['saved'], 0, ',', '.'));

            if (empty($result['saved'])) {
                $message = 'Tidak ditemukan tabel statistik terstruktur per instansi pada publikasi BKN yang diperiksa. Tidak ada data pelamar yang disimpan.';
                $run->update([
                    'status' => 'failed',
                    'records_received' => 0,
                    'finished_at' => now(),
                    'error_message' => $message,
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

            $this->info('Snapshot statistik instansi berhasil disimpan.');
            foreach ($result['sources'] as $source) {
                $this->line('Sumber: ' . $source);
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
