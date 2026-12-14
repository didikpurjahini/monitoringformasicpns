<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BknApplicantStatsService
{
    private $baseUrl = 'https://www.bkn.go.id';

    /**
     * Urutan sumber:
     * 1. Publikasi BKN yang menyediakan tabel HTML.
     * 2. Arsip publik yang menyalin tabel dari infografik BKN.
     *
     * Sumber arsip tidak diklaim sebagai API resmi BKN. URL dapat diganti
     * melalui BKN_APPLICANT_ARCHIVE_URL di environment server.
     */
    private function archiveSources()
    {
        $configured = trim((string) env('BKN_APPLICANT_ARCHIVE_URL', ''));

        $sources = [
            [
                'url' => 'https://analitica.id/tools/jumlah-pendaftar-cpns-2026',
                'name' => 'Arsip statistik pelamar (merujuk infografik BKN)',
            ],
            [
                'url' => 'https://pejuangasn.id/article/update-bkn-134-juta-pelamar-cpns-20262027-baru-487-yang-submit-data-13-desember-2026',
                'name' => 'Arsip publikasi pelamar (mengutip rilis BKN)',
            ],
        ];

        if ($configured !== '') {
            array_unshift($sources, [
                'url' => $configured,
                'name' => 'Sumber arsip statistik pelamar terkonfigurasi',
            ]);
        }

        return $sources;
    }

    public function sync()
    {
        $agencyMap = $this->buildAgencyMap();

        if (empty($agencyMap)) {
            throw new RuntimeException('Data instansi belum tersedia. Sinkronkan data formasi terlebih dahulu.');
        }

        $officialResult = $this->syncFromBknWordpress($agencyMap);

        if ($officialResult['saved'] > 0) {
            return $officialResult;
        }

        // Fallback: halaman arsip yang menyalin tabel dari infografik BKN.
        // Berhenti pada sumber pertama yang memiliki tabel valid agar snapshot
        // dengan waktu yang sama tidak saling menimpa antar situs.
        $checked = $officialResult['checked'];
        $lastErrors = [];

        foreach ($this->archiveSources() as $source) {
            try {
                $response = Http::withHeaders([
                    'Accept' => 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8',
                    'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36',
                    'Referer' => 'https://www.google.com/',
                ])->timeout(45)->withOptions([
                    'allow_redirects' => true,
                ])->get($source['url']);

                if (!$response->successful()) {
                    $lastErrors[] = $source['url'] . ' HTTP ' . $response->status();
                    continue;
                }

                $checked++;
                $html = $response->body();
                $rows = $this->extractStatisticsTable($html, $agencyMap);

                if (empty($rows)) {
                    $lastErrors[] = $source['url'] . ' tidak memiliki tabel instansi/pelamar/submit yang dapat dibaca';
                    continue;
                }

                $capturedAt = $this->extractCapturedAt($html, null);

                if (!$capturedAt) {
                    $lastErrors[] = $source['url'] . ' tidak mencantumkan tanggal/waktu rilis yang bisa diverifikasi';
                    continue;
                }

                $saved = $this->saveSnapshot(
                    $rows,
                    $capturedAt,
                    $source['name'],
                    $source['url'],
                    $capturedAt
                );

                return [
                    'saved' => $saved,
                    'checked' => $checked,
                    'sources' => [$source['url']],
                    'source_type' => 'archive',
                    'captured_at' => $capturedAt->format('Y-m-d H:i:s'),
                ];
            } catch (\Throwable $e) {
                $lastErrors[] = $source['url'] . ': ' . $e->getMessage();
            }
        }

        return [
            'saved' => 0,
            'checked' => $checked,
            'sources' => [],
            'source_type' => null,
            'errors' => $lastErrors,
        ];
    }

    private function syncFromBknWordpress(array $agencyMap)
    {
        $queries = [
            'jumlah pelamar CPNS 2026',
            'pelamar dan submit per instansi',
            'statistik pelamar CPNS',
        ];

        $posts = [];

        foreach ($queries as $query) {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'User-Agent' => 'Mozilla/5.0 (compatible; MonitoringFormasiCPNS/1.0)',
            ])->timeout(30)->get($this->baseUrl . '/wp-json/wp/v2/search', [
                'search' => $query,
                'per_page' => 20,
                'type' => 'post',
                'subtype' => 'post',
            ]);

            $response->throw();
            $items = $response->json();

            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                if (!empty($item['id'])) {
                    $posts[$item['id']] = $item;
                }
            }
        }

        if (empty($posts)) {
            return ['saved' => 0, 'checked' => 0, 'sources' => []];
        }

        $checked = 0;

        foreach ($posts as $post) {
            $postId = (int) $post['id'];
            $articleResponse = Http::withHeaders([
                'Accept' => 'application/json',
                'User-Agent' => 'Mozilla/5.0 (compatible; MonitoringFormasiCPNS/1.0)',
            ])->timeout(30)->get($this->baseUrl . '/wp-json/wp/v2/posts/' . $postId, [
                '_fields' => 'id,date,link,title,content',
            ]);

            if (!$articleResponse->successful()) {
                continue;
            }

            $article = $articleResponse->json();
            $html = $article['content']['rendered'] ?? '';

            if (!$html) {
                continue;
            }

            $checked++;
            $rows = $this->extractStatisticsTable($html, $agencyMap);

            if (empty($rows)) {
                continue;
            }

            $publishedAt = !empty($article['date']) ? Carbon::parse($article['date']) : now();
            $capturedAt = $this->extractCapturedAt($html, $publishedAt);
            $sourceUrl = $article['link'] ?? ($post['url'] ?? $this->baseUrl);
            $sourceTitle = isset($article['title']['rendered'])
                ? strip_tags($article['title']['rendered'])
                : 'Publikasi BKN';

            $saved = $this->saveSnapshot(
                $rows,
                $capturedAt,
                $sourceTitle,
                $sourceUrl,
                $publishedAt
            );

            if ($saved > 0) {
                return [
                    'saved' => $saved,
                    'checked' => $checked,
                    'sources' => [$sourceUrl],
                    'source_type' => 'bkn',
                    'captured_at' => $capturedAt->format('Y-m-d H:i:s'),
                ];
            }
        }

        return ['saved' => 0, 'checked' => $checked, 'sources' => []];
    }

    private function buildAgencyMap()
    {
        $map = [];

        foreach (DB::table('agencies')->select('id', 'name')->get() as $agency) {
            $normalized = $this->normalizeName($agency->name);
            if ($normalized !== '') {
                $map[$normalized] = (int) $agency->id;
            }
        }

        // Alias dipakai hanya untuk nama lembaga yang lazim ditulis berbeda
        // di publikasi. Tidak ada pencocokan fuzzy agar angka tidak salah instansi.
        $aliases = [
            'kepolisian negara' => [
                'kepolisian negara republik indonesia',
                'kepolisian negara ri',
                'polri',
            ],
            'mahkamah agung' => [
                'mahkamah agung ri',
                'mahkamah agung republik indonesia',
            ],
            'kementerian kependudukan dan pembangunan keluarga bkkbn' => [
                'kementerian kependudukan dan pembangunan keluarga',
                'kemendukbangga',
                'bkkbn',
            ],
        ];

        foreach ($aliases as $canonical => $names) {
            $id = $map[$this->normalizeName($canonical)] ?? null;

            if (!$id) {
                foreach ($map as $name => $agencyId) {
                    if (strpos($name, $this->normalizeName('kementerian kependudukan dan pembangunan keluarga')) !== false) {
                        $id = $agencyId;
                        break;
                    }
                }
            }

            if ($id) {
                foreach ($names as $alias) {
                    $map[$this->normalizeName($alias)] = $id;
                }
            }
        }

        return $map;
    }

    private function saveSnapshot(array $rows, Carbon $capturedAt, $sourceName, $sourceUrl, Carbon $publishedAt)
    {
        $saved = 0;
        $captured = $capturedAt->format('Y-m-d H:i:s');
        $sourceHash = hash('sha256', json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        DB::transaction(function () use ($rows, $captured, $sourceName, $sourceUrl, $publishedAt, $sourceHash, &$saved) {
            foreach ($rows as $row) {
                $snapshotKey = [
                    'agency_id' => $row['agency_id'],
                    'captured_at' => $captured,
                ];

                $values = [
                    'applicants' => $row['applicants'],
                    'submitted' => $row['submitted'],
                    'source_url' => $sourceUrl,
                    'source_name' => $sourceName,
                    'source_published_at' => $publishedAt->format('Y-m-d H:i:s'),
                    'source_hash' => $sourceHash,
                    'updated_at' => now(),
                ];

                $existing = DB::table('applicant_stat_snapshots')
                    ->where($snapshotKey)
                    ->first();

                if ($existing) {
                    // Jangan mengganti snapshot yang sama waktunya dengan
                    // sumber yang berbeda bila data lama sudah ada.
                    if ((int) $existing->applicants !== (int) $row['applicants']
                        || (int) $existing->submitted !== (int) $row['submitted']) {
                        continue;
                    }

                    DB::table('applicant_stat_snapshots')
                        ->where($snapshotKey)
                        ->update($values);
                } else {
                    DB::table('applicant_stat_snapshots')->insert(
                        array_merge($snapshotKey, $values, ['created_at' => now()])
                    );
                }

                $saved++;
            }
        });

        return $saved;
    }

    private function extractStatisticsTable($html, array $agencyMap)
    {
        if (!class_exists(\DOMDocument::class)) {
            throw new RuntimeException('Ekstensi PHP DOM/XML belum aktif pada server.');
        }

        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument('1.0', 'UTF-8');
        $document->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($document);
        $result = [];

        foreach ($xpath->query('//table') as $table) {
            $rows = $xpath->query('.//tr', $table);
            if (!$rows || $rows->length < 2) {
                continue;
            }

            $headerIndexes = null;

            foreach ($rows as $row) {
                $cells = $xpath->query('./th|./td', $row);
                $headers = [];

                foreach ($cells as $cell) {
                    $headers[] = $this->normalizeHeader($cell->textContent);
                }

                $agencyIndex = $this->findHeader($headers, ['instansi', 'nama instansi']);
                $applicantIndex = $this->findHeader($headers, ['pelamar', 'pendaftar', 'memilih formasi']);
                $submittedIndex = $this->findHeader($headers, ['submit', 'sudah submit', 'submit pendaftaran']);

                if ($agencyIndex !== null && $applicantIndex !== null && $submittedIndex !== null) {
                    $headerIndexes = [
                        'agency' => $agencyIndex,
                        'applicants' => $applicantIndex,
                        'submitted' => $submittedIndex,
                    ];
                    continue;
                }

                if (!$headerIndexes) {
                    continue;
                }

                $values = [];
                foreach ($cells as $cell) {
                    $values[] = trim(preg_replace('/\s+/u', ' ', $cell->textContent));
                }

                $agencyName = $values[$headerIndexes['agency']] ?? '';
                $normalized = $this->normalizeName($agencyName);

                if ($normalized === '' || strpos($normalized, 'total') !== false || strpos($normalized, 'jumlah') !== false) {
                    continue;
                }

                $agencyId = $this->resolveAgencyId($normalized, $agencyMap);
                if (!$agencyId) {
                    continue;
                }

                $applicants = $this->parseNumber($values[$headerIndexes['applicants']] ?? '');
                $submitted = $this->parseNumber($values[$headerIndexes['submitted']] ?? '');

                if ($applicants === null || $submitted === null || $submitted > $applicants) {
                    continue;
                }

                $result[$agencyId] = [
                    'agency_id' => $agencyId,
                    'applicants' => $applicants,
                    'submitted' => $submitted,
                ];
            }
        }

        return array_values($result);
    }

    private function resolveAgencyId($normalized, array $agencyMap)
    {
        if (isset($agencyMap[$normalized])) {
            return $agencyMap[$normalized];
        }

        // Beberapa arsip menampilkan singkatan di depan nama resmi,
        // misalnya "Kemenlu Kementerian Luar Negeri". Cocokkan hanya
        // nama resmi yang cukup panjang dan harus menghasilkan satu ID unik.
        $matches = [];

        foreach ($agencyMap as $knownName => $agencyId) {
            if (strlen($knownName) < 12) {
                continue;
            }

            if (strpos($normalized, $knownName) !== false) {
                $matches[$knownName] = $agencyId;
            }
        }

        if (count(array_unique(array_values($matches))) === 1 && !empty($matches)) {
            return reset($matches);
        }

        return null;
    }

    private function normalizeHeader($value)
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = str_replace(['jumlah', 'total'], '', $value);
        return trim(preg_replace('/[^a-z0-9 ]/u', ' ', $value));
    }

    private function findHeader(array $headers, array $candidates)
    {
        foreach ($headers as $index => $header) {
            foreach ($candidates as $candidate) {
                if ($header === $candidate || strpos($header, $candidate) !== false) {
                    return $index;
                }
            }
        }

        return null;
    }

    private function normalizeName($value)
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = str_replace(['&', ' dan '], [' dan ', ' dan '], $value);
        $value = preg_replace('/\b(rep\.\s*indonesia|republik indonesia|ri)\b/u', '', $value);
        $value = preg_replace('/[^a-z0-9]+/u', ' ', $value);
        return trim(preg_replace('/\s+/u', ' ', $value));
    }

    private function parseNumber($value)
    {
        // Ambil angka pertama saja. Beberapa arsip menampilkan submit sebagai
        // "1.613 (32,3%)"; menghapus semua karakter non-digit akan salah
        // membaca nilai itu sebagai 1613323.
        if (!preg_match('/[0-9][0-9.,]*/', (string) $value, $matches)) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $matches[0]);
        return $digits === '' ? null : (int) $digits;
    }

    private function extractCapturedAt($html, $fallback)
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        $months = [
            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
            'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
            'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
        ];

        $pattern = '/(?:data\s+)?(?:per|hingga|update|tanggal)\s+(\d{1,2})\s+(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\s+(\d{4})(?:[,\s]+(?:pukul\s+)?(\d{1,2})[.:](\d{2}))?/iu';

        if (preg_match($pattern, $text, $matches)) {
            $month = $months[mb_strtolower($matches[2], 'UTF-8')] ?? null;

            if ($month) {
                $hour = isset($matches[4]) ? (int) $matches[4] : 0;
                $minute = isset($matches[5]) ? (int) $matches[5] : 0;

                try {
                    return Carbon::create((int) $matches[3], $month, (int) $matches[1], $hour, $minute, 0, 'Asia/Jakarta');
                } catch (\Throwable $e) {
                    // Gunakan tanggal fallback bila tanggal publikasi tidak valid.
                }
            }
        }

        return $fallback;
    }
}
