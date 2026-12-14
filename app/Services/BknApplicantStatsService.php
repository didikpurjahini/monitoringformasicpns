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
     * Cari publikasi statistik di situs resmi BKN, lalu baca tabel
     * HTML yang secara eksplisit memiliki kolom instansi, pelamar, dan submit.
     * Tidak mengambil angka dari situs pihak ketiga atau menebak angka formasi.
     */
    public function sync()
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
            throw new RuntimeException('Situs BKN tidak mengembalikan hasil pencarian publikasi statistik.');
        }

        $agencyMap = [];
        foreach (DB::table('agencies')->select('id', 'name')->get() as $agency) {
            $agencyMap[$this->normalizeName($agency->name)] = $agency->id;
        }

        if (empty($agencyMap)) {
            throw new RuntimeException('Data instansi belum tersedia. Sinkronkan data formasi terlebih dahulu.');
        }

        $saved = 0;
        $checked = 0;
        $sources = [];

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
            $html = isset($article['content']['rendered']) ? $article['content']['rendered'] : '';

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
            $sourceUrl = !empty($article['link']) ? $article['link'] : ($post['url'] ?? $this->baseUrl);
            $sourceTitle = isset($article['title']['rendered']) ? strip_tags($article['title']['rendered']) : 'Publikasi BKN';
            $sourceHash = hash('sha256', $html);

            foreach ($rows as $row) {
                $snapshotKey = [
                    'agency_id' => $row['agency_id'],
                    'captured_at' => $capturedAt->format('Y-m-d H:i:s'),
                ];

                $snapshotValues = [
                    'applicants' => $row['applicants'],
                    'submitted' => $row['submitted'],
                    'source_url' => $sourceUrl,
                    'source_name' => $sourceTitle,
                    'source_published_at' => $publishedAt->format('Y-m-d H:i:s'),
                    'source_hash' => $sourceHash,
                    'updated_at' => now(),
                ];

                $exists = DB::table('applicant_stat_snapshots')
                    ->where($snapshotKey)
                    ->exists();

                if ($exists) {
                    DB::table('applicant_stat_snapshots')
                        ->where($snapshotKey)
                        ->update($snapshotValues);
                } else {
                    DB::table('applicant_stat_snapshots')->insert(
                        array_merge($snapshotKey, $snapshotValues, [
                            'created_at' => now(),
                        ])
                    );
                }
                $saved++;
            }

            $sources[] = $sourceUrl;
        }

        return [
            'saved' => $saved,
            'checked' => $checked,
            'sources' => array_values(array_unique($sources)),
        ];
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

            foreach ($rows as $rowIndex => $row) {
                $cells = $xpath->query('./th|./td', $row);
                $headers = [];

                foreach ($cells as $cell) {
                    $headers[] = $this->normalizeHeader($cell->textContent);
                }

                $agencyIndex = $this->findHeader($headers, ['instansi', 'nama instansi']);
                $applicantIndex = $this->findHeader($headers, ['pelamar', 'pendaftar', 'memilih formasi', 'jumlah pelamar']);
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

                $maxIndex = max($headerIndexes);
                if (!isset($values[$maxIndex])) {
                    continue;
                }

                $agencyName = $values[$headerIndexes['agency']] ?? '';
                $normalized = $this->normalizeName($agencyName);

                if (!$normalized || strpos($normalized, 'total') !== false || strpos($normalized, 'jumlah') !== false) {
                    continue;
                }

                if (!isset($agencyMap[$normalized])) {
                    continue;
                }

                $applicants = $this->parseNumber($values[$headerIndexes['applicants']] ?? '');
                $submitted = $this->parseNumber($values[$headerIndexes['submitted']] ?? '');

                if ($applicants === null || $submitted === null || $submitted > $applicants) {
                    continue;
                }

                $result[$agencyMap[$normalized]] = [
                    'agency_id' => $agencyMap[$normalized],
                    'applicants' => $applicants,
                    'submitted' => $submitted,
                ];
            }
        }

        return array_values($result);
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
        $value = preg_replace('/\b(ri|republik indonesia)\b/u', '', $value);
        $value = preg_replace('/[^a-z0-9]+/u', ' ', $value);
        return trim(preg_replace('/\s+/u', ' ', $value));
    }

    private function parseNumber($value)
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $value);
        if ($digits === '') {
            return null;
        }

        $number = (int) $digits;
        return $number >= 0 ? $number : null;
    }

    private function extractCapturedAt($html, Carbon $fallback)
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        $months = [
            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
            'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
            'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
        ];

        $pattern = '/(?:data\s+)?(?:per|tanggal)\s+(\d{1,2})\s+(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\s+(\d{4})(?:\s+(?:pukul\s+)?(\d{1,2})[.:](\d{2}))?/iu';

        if (preg_match($pattern, $text, $matches)) {
            $month = $months[mb_strtolower($matches[2], 'UTF-8')] ?? null;
            if ($month) {
                $hour = isset($matches[4]) ? (int) $matches[4] : 0;
                $minute = isset($matches[5]) ? (int) $matches[5] : 0;

                try {
                    return Carbon::create((int) $matches[3], $month, (int) $matches[1], $hour, $minute, 0);
                } catch (\Throwable $e) {
                    // Gunakan tanggal publikasi jika tanggal pada konten tidak valid.
                }
            }
        }

        return $fallback;
    }
}
