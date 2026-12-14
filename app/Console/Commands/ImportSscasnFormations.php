<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use JsonMachine\Items;
use Throwable;

class ImportSscasnFormations extends Command
{
    protected $signature = 'sscasn:import
                            {--run= : ID sync_runs yang akan diimpor}
                            {--chunk=200 : Jumlah data per batch}';

    protected $description = 'Import data formasi CPNS dari JSON SSCASN';

    public function handle()
    {
        $runId = $this->option('run');
        $chunkSize = max(50, (int) $this->option('chunk'));

        if ($runId) {
            $run = DB::table('sync_runs')
                ->where('id', $runId)
                ->where('status', 'success')
                ->first();
        } else {
            $run = DB::table('sync_runs')
                ->where('status', 'success')
                ->whereNotNull('payload_path')
                ->orderByDesc('id')
                ->first();
        }

        if (!$run) {
            $this->error('Data sync berhasil tidak ditemukan.');
            return 1;
        }

        $file = storage_path('app/' . $run->payload_path);

        if (!is_file($file)) {
            $this->error('File JSON tidak ditemukan: ' . $file);
            return 1;
        }

        $this->info('File: ' . $file);
        $this->info('Sync Run ID: ' . $run->id);
        $this->info('Ukuran: ' . round(filesize($file) / 1024 / 1024, 2) . ' MB');

        $processed = 0;
        $skipped = 0;

        try {
            $items = Items::fromFile($file, [
                'pointer' => '/data'
            ]);

            $batch = [];

            foreach ($items as $item) {
                $row = (array) $item;

                if (
                    empty($row['id']) ||
                    empty($row['instansi']) ||
                    strtoupper(trim($row['jenis_pengadaan'] ?? '')) !== 'CPNS'
                ) {
                    $skipped++;
                    continue;
                }

                $batch[] = $row;

                if (count($batch) >= $chunkSize) {
                    $this->importBatch($batch);
                    $processed += count($batch);
                    $batch = [];

                    $this->info(
                        'Berhasil diproses: ' . number_format($processed)
                    );
                }
            }

            if (!empty($batch)) {
                $this->importBatch($batch);
                $processed += count($batch);
            }

            DB::table('sync_runs')
                ->where('id', $run->id)
                ->update([
                    'records_received' => $processed,
                    'updated_at' => now(),
                ]);

            $this->newLine();
            $this->info('IMPORT SELESAI');
            $this->info('Berhasil diproses: ' . number_format($processed));
            $this->info('Dilewati: ' . number_format($skipped));

            return 0;

        } catch (Throwable $e) {
            Log::error('Import SSCASN gagal', [
                'run_id' => $run->id,
                'processed' => $processed,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $this->error('IMPORT GAGAL');
            $this->error($e->getMessage());
            $this->error('Periksa storage/logs/laravel.log');

            return 1;
        }
    }

    private function importBatch(array $rows)
    {
        DB::transaction(function () use ($rows) {

            $now = now();

            /*
             * 1. Ambil atau buat data instansi.
             */
            $agencyNames = [];

            foreach ($rows as $row) {
                $name = trim($row['instansi']);

                $agencyNames[$name] = $name;
            }

            $existingAgencies = DB::table('agencies')
                ->whereIn('name', array_values($agencyNames))
                ->get(['id', 'name']);

            $agencyMap = [];

            foreach ($existingAgencies as $agency) {
                $agencyMap[$agency->name] = $agency->id;
            }

            foreach ($agencyNames as $name) {
                if (!isset($agencyMap[$name])) {
                    DB::table('agencies')->insert([
                        'name' => $name,
                        'external_code' => null,
                        'category' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $existingAgencies = DB::table('agencies')
                ->whereIn('name', array_values($agencyNames))
                ->get(['id', 'name']);

            foreach ($existingAgencies as $agency) {
                $agencyMap[$agency->name] = $agency->id;
            }

            /*
             * 2. Siapkan data formasi.
             */
            $formations = [];
            $externalIds = [];

            foreach ($rows as $row) {
                $externalId = trim($row['id']);
                $agencyName = trim($row['instansi']);

                $formations[] = [
                    'agency_id' => $agencyMap[$agencyName],
                    'external_id' => $externalId,
                    'position_name' => trim(
                        $row['nama_jabatan'] ?? 'Tidak diketahui'
                    ),
                    'formation_type' => 'CPNS',
                    'quota' => max(0, (int) ($row['jumlah'] ?? 0)),
                    'status' => null,
                    'raw_payload' => json_encode(
                        $row,
                        JSON_UNESCAPED_UNICODE |
                        JSON_UNESCAPED_SLASHES
                    ),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $externalIds[] = $externalId;
            }

            /*
             * 3. Insert/update formasi berdasarkan external_id.
             */
            DB::table('formations')->upsert(
                $formations,
                ['external_id'],
                [
                    'agency_id',
                    'position_name',
                    'formation_type',
                    'quota',
                    'status',
                    'raw_payload',
                    'updated_at',
                ]
            );

            /*
             * 4. Ambil ID database formasi.
             */
            $formationMap = [];

            $formationRecords = DB::table('formations')
                ->whereIn('external_id', $externalIds)
                ->get(['id', 'external_id']);

            foreach ($formationRecords as $formation) {
                $formationMap[$formation->external_id] = $formation->id;
            }

            $formationIds = array_values($formationMap);

            /*
             * 5. Hapus pendidikan dan lokasi lama.
             * Data akan dibuat ulang agar sinkronisasi tidak duplikat.
             */
            if (!empty($formationIds)) {
                DB::table('formation_educations')
                    ->whereIn('formation_id', $formationIds)
                    ->delete();

                DB::table('formation_locations')
                    ->whereIn('formation_id', $formationIds)
                    ->delete();
            }

            /*
             * 6. Siapkan data pendidikan dan lokasi.
             */
            $educations = [];
            $locations = [];

            foreach ($rows as $row) {
                $externalId = trim($row['id']);

                if (!isset($formationMap[$externalId])) {
                    continue;
                }

                $formationId = $formationMap[$externalId];

                /*
                 * Pendidikan dipisahkan berdasarkan tanda pipe.
                 */
                $educationText = $row['nama_pendidikan'] ?? '';

                $educationItems = explode('|', $educationText);

                foreach ($educationItems as $education) {
                    $education = trim($education);

                    if ($education === '') {
                        continue;
                    }

                    $level = null;

                    if (preg_match(
                        '/^(S-3|S-2|S-1|D-IV|D-III|D-II|D-I|S3|S2|S1|D4|D3|D2|D1)\b/i',
                        $education,
                        $matches
                    )) {
                        $level = strtoupper($matches[1]);
                    }

                    $educations[] = [
                        'formation_id' => $formationId,
                        'education_level' => $level,
                        'study_program' => $education,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                /*
                 * Lokasi asli disimpan utuh.
                 * Jangan menganggap bagian lokasi sebagai provinsi
                 * atau kabupaten sebelum ada pemetaan yang valid.
                 */
                $location = trim($row['lokasi_formasi'] ?? '');

                if ($location !== '') {
                    $locations[] = [
                        'formation_id' => $formationId,
                        'province' => null,
                        'regency' => null,
                        'work_unit' => $location,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            /*
             * 7. Simpan pendidikan secara batch.
             */
            foreach (array_chunk($educations, 500) as $educationChunk) {
                DB::table('formation_educations')
                    ->insert($educationChunk);
            }

            /*
             * 8. Simpan lokasi secara batch.
             */
            foreach (array_chunk($locations, 500) as $locationChunk) {
                DB::table('formation_locations')
                    ->insert($locationChunk);
            }
        });
    }
}
