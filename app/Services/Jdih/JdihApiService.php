<?php

namespace App\Services\Jdih;

use App\Services\Content\PlainText;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;
use UnexpectedValueException;

/**
 * Mengambil produk hukum terbaru dari JDIH DPRD Kota Singkawang (API publik).
 *
 * Keamanan (sama dengan Media Center dan Satu Data):
 * - Permintaan hanya ke api_url dari config; filter jenis dan status divalidasi
 *   ketat (anti-SSRF, A01) dan tidak pernah berupa URL.
 * - Teks dijadikan teks polos; tautan dokumen dirakit sendiri dari ID numerik
 *   yang sudah divalidasi, tidak diambil dari respons (A05).
 * - Kegagalan tidak di-cache dan tidak memutus halaman: pemanggil menerima
 *   daftar kosong dan kejadian dicatat di log (A10).
 */
class JdihApiService
{
    /** Kode jenis peraturan (slug), sama dengan validasi di API JDIH. */
    public const JENIS_PATTERN = '/^[a-z0-9-]{1,80}$/';

    public const STATUSES = ['berlaku', 'dicabut'];

    /**
     * Peraturan terbaru (urut terbaru), opsional per jenis dan status. Tidak pernah melempar exception.
     *
     * @return list<LegalDocumentItem>
     */
    public function latest(?string $jenis = null, ?string $status = null, int $limit = 5): array
    {
        if (! $this->validFilters($jenis, $status)) {
            Log::warning('Filter JDIH ditolak.', ['jenis' => Str::limit((string) $jenis, 60), 'status' => Str::limit((string) $status, 20)]);

            return [];
        }

        $limit = $this->clampLimit($limit);

        try {
            /** @var list<array{id: string, title: string, jenis: ?string, nomor: ?string, tahun: ?int, status: ?string, enacted_at: ?string, url: string}> $rows */
            $rows = Cache::flexible(
                $this->cacheKey($jenis, $status, $limit),
                [(int) config('jdih.cache.fresh'), (int) config('jdih.cache.stale')],
                fn (): array => $this->request($jenis, $status, $limit),
            );
        } catch (Throwable $e) {
            Log::warning('JDIH tidak dapat diakses; blok produk hukum kosong.', [
                'jenis' => $jenis,
                'status' => $status,
                'error' => $e->getMessage(),
            ]);

            return [];
        }

        return array_map(LegalDocumentItem::fromArray(...), $rows);
    }

    /**
     * Ambil ulang dari JDIH dan ganti isi cache (dipakai jdih:warm).
     *
     * Cache lama hanya diganti bila permintaan berhasil.
     *
     * @throws Throwable bila JDIH tidak dapat diakses atau filter tidak valid
     */
    public function refresh(?string $jenis, ?string $status, int $limit): int
    {
        if (! $this->validFilters($jenis, $status)) {
            throw new UnexpectedValueException('Filter JDIH tidak valid.');
        }

        $limit = $this->clampLimit($limit);
        $rows = $this->request($jenis, $status, $limit);
        $key = $this->cacheKey($jenis, $status, $limit);

        Cache::forget($key);
        Cache::flexible($key, [(int) config('jdih.cache.fresh'), (int) config('jdih.cache.stale')], fn (): array => $rows);

        return count($rows);
    }

    /**
     * Jenis peraturan untuk dropdown di editor (cache sehari). Kosong bila JDIH tidak dapat diakses.
     *
     * @return list<array{kode: string, nama: string}>
     */
    public function jenisOptions(): array
    {
        // Setelah gagal, jangan menunggu timeout lagi tiap kali editor dibuka.
        if (Cache::has('jdih:jenis-peraturan:down')) {
            return [];
        }

        try {
            /** @var list<array{kode: string, nama: string}> */
            return Cache::remember('jdih:jenis-peraturan', now()->plus(days: 1), function (): array {
                $body = $this->client()->get('/referensi/jenis-peraturan')->throw()->json();
                $rows = is_array($body) ? ($body['data'] ?? null) : null;

                if (! is_array($rows)) {
                    throw new UnexpectedValueException('Respons JDIH tidak memuat daftar jenis peraturan.');
                }

                $options = [];

                foreach ($rows as $row) {
                    $kode = is_array($row) ? ($row['kode'] ?? null) : null;
                    $nama = is_array($row) ? PlainText::fromHtml($row['nama'] ?? null) : null;

                    if (is_string($kode) && preg_match(self::JENIS_PATTERN, $kode) && $nama !== null) {
                        $options[] = ['kode' => $kode, 'nama' => Str::limit($nama, 100)];
                    }
                }

                return $options;
            });
        } catch (Throwable $e) {
            Log::warning('Daftar jenis peraturan JDIH tidak dapat diambil.', ['error' => $e->getMessage()]);
            Cache::put('jdih:jenis-peraturan:down', true, now()->plus(minutes: 1));

            return [];
        }
    }

    /**
     * Halaman daftar produk hukum di situs JDIH untuk pengunjung.
     */
    public function indexUrl(?string $jenis): string
    {
        $url = config('jdih.site_url').'/dokumen';

        return $jenis !== null && preg_match(self::JENIS_PATTERN, $jenis)
            ? $url.'?jenis='.rawurlencode($jenis)
            : $url;
    }

    private function validFilters(?string $jenis, ?string $status): bool
    {
        return ($jenis === null || preg_match(self::JENIS_PATTERN, $jenis) === 1)
            && ($status === null || in_array($status, self::STATUSES, true));
    }

    private function clampLimit(int $limit): int
    {
        return max(1, min($limit, (int) config('jdih.max_items')));
    }

    private function cacheKey(?string $jenis, ?string $status, int $limit): string
    {
        return 'jdih:peraturan:'.($jenis ?? '_all').':'.($status ?? '_all').":{$limit}";
    }

    /**
     * @return list<array{id: string, title: string, jenis: ?string, nomor: ?string, tahun: ?int, status: ?string, enacted_at: ?string, url: string}>
     */
    private function request(?string $jenis, ?string $status, int $limit): array
    {
        $query = array_filter([
            'tipe' => 'peraturan',
            'sort' => 'terbaru',
            'per_page' => $limit,
            'jenis' => $jenis,
            'status' => $status,
        ], fn (mixed $value): bool => $value !== null);

        $body = $this->client()->get('/dokumen', $query)->throw()->json();
        $documents = is_array($body) ? ($body['data'] ?? null) : null;

        if (! is_array($documents)) {
            throw new UnexpectedValueException('Respons JDIH tidak memuat daftar dokumen.');
        }

        return array_values(array_filter(array_map($this->normalize(...), $documents)));
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('jdih.api_url'))
            // Jangan ikuti redirect: server tidak boleh diarahkan ke host lain/internal (SSRF, A01).
            ->withoutRedirecting()
            ->acceptJson()
            ->withUserAgent('MosoPortal/3 (+'.config('app.url').')')
            ->connectTimeout((int) config('jdih.connect_timeout'))
            ->timeout((int) config('jdih.timeout'))
            // GET aman diulang: hanya untuk gangguan koneksi, error server, dan 429.
            ->retry([200, 500], 0, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException
                    && ($exception->response->serverError() || $exception->response->status() === 429)));
    }

    /**
     * @param  mixed  $document  Satu item dari /dokumen
     * @return array{id: string, title: string, jenis: ?string, nomor: ?string, tahun: ?int, status: ?string, enacted_at: ?string, url: string}|null
     */
    private function normalize(mixed $document): ?array
    {
        if (! is_array($document)) {
            return null;
        }

        $id = $document['id'] ?? null;
        $title = PlainText::fromHtml($document['judul'] ?? null);

        // Tautan dirakit dari ID, jadi ID harus berupa angka saja.
        if ((! is_int($id) && ! is_string($id)) || ! preg_match('/^\d{1,12}$/', (string) $id) || $title === null) {
            return null;
        }

        $status = $document['status'] ?? null;
        $nomor = PlainText::fromHtml($document['nomor'] ?? null);
        $jenis = PlainText::fromHtml($document['jenis'] ?? null);

        return [
            'id' => (string) $id,
            'title' => Str::limit($title, 300),
            'jenis' => $jenis !== null ? Str::limit($jenis, 100) : null,
            'nomor' => $nomor !== null ? Str::limit($nomor, 30) : null,
            'tahun' => is_numeric($document['tahun'] ?? null) ? (int) $document['tahun'] : null,
            'status' => is_string($status) && in_array($status, self::STATUSES, true) ? $status : null,
            'enacted_at' => $this->date($document['tanggal_penetapan'] ?? null),
            'url' => config('jdih.site_url').'/dokumen/'.$id,
        ];
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            // Carbon 3 melempar untuk tanggal yang tidak ada (mis. 2026-02-31); satu dokumen aneh tidak boleh menggagalkan daftar.
            return CarbonImmutable::createFromFormat('!Y-m-d', $value)->format('Y-m-d') === $value ? $value : null;
        } catch (Throwable) {
            return null;
        }
    }
}
