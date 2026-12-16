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
 * Mengambil produk hukum terbaru dari feed JSON JDIH Kota Singkawang.
 *
 * Feed berisi seluruh dokumen dalam satu berkas (tanpa paginasi, filter, maupun 304), jadi seluruh
 * penyaringan, pengurutan, dan pembatasan jumlah dilakukan di sini. Feed diambil sekali lalu disimpan
 * dalam bentuk ringkas; hasil per kombinasi blok disimpan terpisah supaya render halaman tidak
 * membuka seluruh daftar.
 *
 * Keamanan (sama dengan Media Center dan Satu Data):
 * - Permintaan hanya ke feed_url dari config; filter jenis dan status divalidasi ketat (anti-SSRF, A01)
 *   dan tidak pernah berupa URL.
 * - Teks dijadikan teks polos; tautan dokumen dirakit sendiri dari ID numerik dan slug yang lolos pola
 *   ketat, dan hanya diterima bila asal tautan di feed sama dengan site_url (A05).
 * - Kegagalan tidak di-cache dan tidak memutus halaman: pemanggil menerima daftar kosong dan kejadian
 *   dicatat di log (A10).
 *
 * @phpstan-type Item array{id: string, title: string, jenis: ?string, nomor: ?string, tahun: ?int, status: ?string, enacted_at: ?string, url: string}
 * @phpstan-type Document array{id: string, title: string, jenis: ?string, nomor: ?string, tahun: ?int, status: ?string, enacted_at: ?string, url: string, jenis_kode: ?string}
 * @phpstan-type RawDocument array{id: string, title: string, jenis: ?string, nomor: ?string, tahun: ?int, status: ?string, enacted_at: ?string, url: string, jenis_kode: ?string, jenis_asli: ?string, sort: string}
 * @phpstan-type Feed array{documents: list<Document>, jenis: array<string, array{nama: string, asli: string, jumlah: int}>}
 * @phpstan-type Listing array{items: list<Item>, index_url: string}
 */
class JdihApiService
{
    /** Kode jenis peraturan (slug dari nama jenis di feed, mis. "peraturan-walikota"). */
    public const JENIS_PATTERN = '/^[a-z0-9-]{1,80}$/';

    public const STATUSES = ['berlaku', 'tidak-berlaku'];

    /**
     * Nilai status dari API DPRD lama yang mungkin masih tersimpan di blok, dan padanannya sekarang.
     * Feed baru menyebut "Tidak Berlaku", bukan "Dicabut".
     */
    public const LEGACY_STATUSES = ['dicabut' => 'tidak-berlaku'];

    /** Path tautan detail di situs JDIH: "/dokumen/{id}-{slug}". Tautan "/dokumen/{id}" saja menghasilkan 404. */
    private const DETAIL_PATH = '#^/dokumen/(\d{1,12})-([a-z0-9]+(?:-[a-z0-9]+)*)$#';

    /** Singkatan yang tetap huruf kapital saat nama jenis (di feed: HURUF KAPITAL) dibuat enak dibaca. */
    private const ACRONYMS = ['DPR', 'DPRD', 'DPD', 'MPR', 'MK', 'MA', 'PTUN', 'RI', 'UU'];

    private const FEED_KEY = 'jdih:v2:feed';

    /**
     * Penanda "JDIH sedang tidak terjangkau": setelah satu pengambilan gagal, pengambilan berikutnya
     * ditunda semenit. Tanpa ini setiap blok di satu halaman mencoba ulang sendiri-sendiri (tiga
     * percobaan per blok, masing-masing sampai timeout), sehingga halaman menunggu puluhan detik.
     */
    private const DOWN_KEY = 'jdih:v2:down';

    /**
     * Padanan status dari API lama ("dicabut") ke nilai sekarang; nilai lain dikembalikan apa adanya
     * (validasi tetap oleh pemanggil).
     */
    public static function normalizeStatus(?string $status): ?string
    {
        return $status === null ? null : (self::LEGACY_STATUSES[$status] ?? $status);
    }

    /**
     * Peraturan terbaru (urut terbaru), opsional per jenis dan status. Tidak pernah melempar exception.
     *
     * @return list<LegalDocumentItem>
     */
    public function latest(?string $jenis = null, ?string $status = null, int $limit = 5): array
    {
        return array_map(LegalDocumentItem::fromArray(...), $this->listing($jenis, $status, $limit)['items']);
    }

    /**
     * Daftar dokumen beserta tautan "lihat semua" untuk satu kombinasi filter. Tidak pernah melempar exception.
     *
     * @return Listing
     */
    public function listing(?string $jenis = null, ?string $status = null, int $limit = 5): array
    {
        $status = self::normalizeStatus($status);

        if (! $this->validFilters($jenis, $status)) {
            Log::warning('Filter JDIH ditolak.', ['jenis' => Str::limit((string) $jenis, 60), 'status' => Str::limit((string) $status, 20)]);

            return ['items' => [], 'index_url' => $this->defaultIndexUrl()];
        }

        $limit = $this->clampLimit($limit);

        try {
            /** @var Listing */
            return Cache::flexible(
                $this->cacheKey($jenis, $status, $limit),
                $this->ttl(),
                fn (): array => $this->buildListing($this->feed(), $jenis, $status, $limit),
            );
        } catch (Throwable $e) {
            Log::warning('JDIH tidak dapat diakses; blok produk hukum kosong.', [
                'jenis' => $jenis,
                'status' => $status,
                'error' => $e->getMessage(),
            ]);

            return ['items' => [], 'index_url' => $this->defaultIndexUrl()];
        }
    }

    /**
     * Ambil ulang feed dari JDIH dan ganti isi cache-nya (dipakai jdih:warm; cukup sekali per putaran).
     *
     * Cache lama hanya diganti bila permintaan berhasil.
     *
     * @return int jumlah dokumen yang lolos validasi
     *
     * @throws Throwable bila JDIH tidak dapat diakses atau isi feed tidak dapat dipakai
     */
    public function refreshFeed(): int
    {
        $feed = $this->fetchFeed();

        Cache::forget(self::FEED_KEY);
        Cache::flexible(self::FEED_KEY, $this->ttl(), fn (): array => $feed);

        return count($feed['documents']);
    }

    /**
     * Hitung ulang hasil satu kombinasi dari feed yang sudah di-cache dan ganti isi cache-nya.
     *
     * @return int jumlah dokumen pada hasil
     *
     * @throws Throwable bila filter tidak valid, atau feed belum ada dan tidak dapat diambil
     */
    public function refresh(?string $jenis, ?string $status, int $limit): int
    {
        $status = self::normalizeStatus($status);

        if (! $this->validFilters($jenis, $status)) {
            throw new UnexpectedValueException('Filter JDIH tidak valid.');
        }

        $limit = $this->clampLimit($limit);
        $listing = $this->buildListing($this->feed(), $jenis, $status, $limit);
        $key = $this->cacheKey($jenis, $status, $limit);

        Cache::forget($key);
        Cache::flexible($key, $this->ttl(), fn (): array => $listing);

        return count($listing['items']);
    }

    /**
     * Jenis dokumen yang ada di feed, untuk dropdown di editor. Kosong bila JDIH tidak dapat diakses.
     *
     * @return list<array{kode: string, nama: string, jumlah: int}>
     */
    public function jenisOptions(): array
    {
        // Setelah gagal, jangan menunggu timeout lagi tiap kali editor dibuka.
        if (Cache::has(self::DOWN_KEY)) {
            return [];
        }

        try {
            $options = [];

            foreach ($this->feed()['jenis'] as $kode => $jenis) {
                $options[] = ['kode' => (string) $kode, 'nama' => $jenis['nama'], 'jumlah' => $jenis['jumlah']];
            }

            usort($options, fn (array $a, array $b): int => [$b['jumlah'], $a['nama']] <=> [$a['jumlah'], $b['nama']]);

            return $options;
        } catch (Throwable $e) {
            Log::warning('Daftar jenis dokumen JDIH tidak dapat diambil.', ['error' => $e->getMessage()]);

            return [];
        }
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
        return 'jdih:v2:list:'.($jenis ?? '_all').':'.($status ?? '_all').":{$limit}";
    }

    /**
     * @return array{int, int}
     */
    private function ttl(): array
    {
        return [(int) config('jdih.cache.fresh'), (int) config('jdih.cache.stale')];
    }

    /**
     * @return Feed
     */
    private function feed(): array
    {
        /** @var Feed */
        return Cache::flexible(self::FEED_KEY, $this->ttl(), function (): array {
            if (Cache::has(self::DOWN_KEY)) {
                throw new UnexpectedValueException('JDIH sedang tidak terjangkau; percobaan berikutnya ditunda.');
            }

            return $this->fetchFeed();
        });
    }

    /**
     * @param  Feed  $feed
     * @return Listing
     */
    private function buildListing(array $feed, ?string $jenis, ?string $status, int $limit): array
    {
        // "Semua jenis" berarti peraturan saja; jenis yang dipilih eksplisit boleh jenis apa pun di feed.
        $excluded = $jenis === null ? (array) config('jdih.exclude_types') : [];
        $items = [];

        foreach ($feed['documents'] as $document) {
            if ($jenis !== null && $document['jenis_kode'] !== $jenis) {
                continue;
            }

            if ($status !== null && $document['status'] !== $status) {
                continue;
            }

            if (in_array($document['jenis_kode'], $excluded, true)) {
                continue;
            }

            unset($document['jenis_kode']);
            $items[] = $document;

            if (count($items) === $limit) {
                break;
            }
        }

        return ['items' => $items, 'index_url' => $this->indexUrl($feed, $jenis)];
    }

    /**
     * Halaman daftar di situs JDIH: disaring per jenis memakai nama jenis asli bila dikenal.
     *
     * @param  Feed  $feed
     */
    private function indexUrl(array $feed, ?string $jenis): string
    {
        $asli = $jenis !== null ? ($feed['jenis'][$jenis]['asli'] ?? null) : null;

        return $asli !== null
            ? config('jdih.site_url').'/dokumen/index?'.http_build_query(['DokumenSearch' => ['jenis_peraturan' => $asli]])
            : $this->defaultIndexUrl();
    }

    private function defaultIndexUrl(): string
    {
        return config('jdih.site_url').'/dokumen/peraturan';
    }

    /**
     * Ambil feed lalu ringkas: dokumen yang lolos validasi (urut terbaru) dan daftar jenisnya.
     *
     * @return Feed
     */
    private function fetchFeed(): array
    {
        try {
            $feed = $this->download();
        } catch (Throwable $e) {
            Cache::put(self::DOWN_KEY, true, now()->plus(minutes: 1));

            throw $e;
        }

        Cache::forget(self::DOWN_KEY);

        return $feed;
    }

    /**
     * @return Feed
     */
    private function download(): array
    {
        $body = $this->client()->get((string) config('jdih.feed_url'))->throw()->body();

        if (strlen($body) > (int) config('jdih.max_bytes')) {
            throw new UnexpectedValueException('Feed JDIH lebih besar dari batas yang diizinkan.');
        }

        $rows = json_decode($body, true);

        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new UnexpectedValueException('Respons JDIH bukan daftar dokumen.');
        }

        $documents = array_values(array_filter(array_map($this->normalize(...), $rows)));

        // Feed berisi data tetapi tidak satu pun lolos: hampir pasti JDIH_SITE_URL tidak cocok dengan asal tautan di feed.
        if ($documents === []) {
            throw new UnexpectedValueException('Tidak ada dokumen JDIH yang lolos validasi ('.count($rows).' baris di feed); periksa JDIH_SITE_URL dan JDIH_FEED_URL.');
        }

        // Terbaru dulu: tanggal penetapan (atau pengundangan, atau awal tahun), lalu ID terbesar.
        usort($documents, fn (array $a, array $b): int => [$b['sort'], (int) $b['id']] <=> [$a['sort'], (int) $a['id']]);

        $jenis = [];

        foreach ($documents as $document) {
            if ($document['jenis_kode'] === null) {
                continue;
            }

            $jenis[$document['jenis_kode']] ??= ['nama' => $document['jenis'], 'asli' => $document['jenis_asli'], 'jumlah' => 0];
            $jenis[$document['jenis_kode']]['jumlah']++;
        }

        $documents = array_map(function (array $document): array {
            unset($document['sort'], $document['jenis_asli']);

            return $document;
        }, $documents);

        return ['documents' => $documents, 'jenis' => $jenis];
    }

    private function client(): PendingRequest
    {
        // Jangan ikuti redirect: server tidak boleh diarahkan ke host lain/internal (SSRF, A01).
        return Http::withoutRedirecting()
            ->acceptJson()
            ->withUserAgent('MosoPortal/4 (+'.config('app.url').')')
            ->connectTimeout((int) config('jdih.connect_timeout'))
            ->timeout((int) config('jdih.timeout'))
            // GET aman diulang: hanya untuk gangguan koneksi, error server, dan 429.
            ->retry([200, 500], 0, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException
                    && ($exception->response->serverError() || $exception->response->status() === 429)));
    }

    /**
     * @param  mixed  $row  Satu objek dari feed
     * @return RawDocument|null
     */
    private function normalize(mixed $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $id = $row['idData'] ?? null;
        $title = PlainText::fromHtml($row['judul'] ?? null);

        // Tautan dirakit dari ID, jadi ID harus berupa angka saja.
        if ((! is_int($id) && ! is_string($id)) || ! preg_match('/^\d{1,12}$/', (string) $id) || $title === null) {
            return null;
        }

        $url = $this->detailUrl((string) $id, $row['urlDetailPeraturan'] ?? null);

        // Setiap item adalah tautan; dokumen tanpa tautan yang sah tidak ada gunanya ditampilkan.
        if ($url === null) {
            return null;
        }

        $asli = PlainText::fromHtml($row['jenis'] ?? null);
        $kode = $asli !== null ? Str::slug($asli) : '';
        $kode = $kode !== '' && preg_match(self::JENIS_PATTERN, $kode) ? $kode : null;
        $nomor = PlainText::fromHtml($row['noPeraturan'] ?? null);
        $enacted = $this->date($row['tanggal_penetapan'] ?? null);
        $tahun = $this->year($row['tahun_pengundangan'] ?? null) ?? ($enacted !== null ? (int) substr($enacted, 0, 4) : null);
        $status = Str::slug(is_string($row['status'] ?? null) ? $row['status'] : '');

        return [
            'id' => (string) $id,
            'title' => Str::limit($title, 300),
            'jenis' => $kode !== null && $asli !== null ? $this->displayName($asli) : null,
            'nomor' => $nomor !== null && $nomor !== '-' ? Str::limit($nomor, 30) : null,
            'tahun' => $tahun,
            'status' => in_array($status, self::STATUSES, true) ? $status : null,
            'enacted_at' => $enacted,
            'url' => $url,
            'jenis_kode' => $kode,
            'jenis_asli' => $kode !== null ? Str::limit((string) $asli, 100, '') : null,
            'sort' => $enacted ?? $this->date($row['tanggal_pengundangan'] ?? null) ?? ($tahun !== null ? sprintf('%04d-00-00', $tahun) : ''),
        ];
    }

    /**
     * Tautan detail dirakit dari ID dan slug yang diambil dari URL di feed. Slug tidak bisa diturunkan
     * dari judul (di feed hanya sebagian kecil yang sama), jadi URL di feed diterima hanya bila asalnya
     * persis site_url, tanpa kredensial, query, maupun fragmen, dan path-nya "/dokumen/{id}-{slug}"
     * dengan id yang sama dengan idData.
     */
    private function detailUrl(string $id, mixed $candidate): ?string
    {
        if (! is_string($candidate)) {
            return null;
        }

        $url = parse_url($candidate);
        $site = parse_url((string) config('jdih.site_url'));

        if ($url === false || $site === false
            || ($url['scheme'] ?? null) !== ($site['scheme'] ?? '')
            || strtolower($url['host'] ?? '') !== strtolower($site['host'] ?? '-')
            || ($url['port'] ?? null) !== ($site['port'] ?? null)
            || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])
            || ! preg_match(self::DETAIL_PATH, $url['path'] ?? '', $match)
            || $match[1] !== $id
            || strlen($match[2]) > 300) {
            return null;
        }

        return config('jdih.site_url').'/dokumen/'.$id.'-'.$match[2];
    }

    /**
     * "PERATURAN WALIKOTA" menjadi "Peraturan Walikota"; singkatan seperti DPRD tetap huruf kapital.
     */
    private function displayName(string $name): string
    {
        $words = array_map(
            fn (string $word): string => in_array($word, self::ACRONYMS, true)
                ? $word
                : mb_convert_case(mb_strtolower($word), MB_CASE_TITLE),
            explode(' ', $name),
        );

        return Str::limit(implode(' ', $words), 100, '');
    }

    private function year(mixed $value): ?int
    {
        return (is_string($value) || is_int($value)) && preg_match('/^\d{4}$/', (string) $value) ? (int) $value : null;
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
