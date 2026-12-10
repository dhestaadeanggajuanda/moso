<?php

namespace App\Services\SatuData;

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
 * Mengambil dataset terbaru dari Satu Data Kota Singkawang (CKAN Action API).
 *
 * Keamanan (sama dengan Media Center):
 * - Permintaan hanya ke ckan_url dari config; slug organisasi divalidasi ketat
 *   (anti-SSRF, A01) dan tidak pernah berupa URL.
 * - Judul dan deskripsi dijadikan teks polos; tautan dataset dirakit sendiri
 *   dari slug yang lolos pola, tidak diambil dari respons (A05).
 * - Kegagalan tidak di-cache dan tidak memutus halaman: pemanggil menerima
 *   daftar kosong dan kejadian dicatat di log (A10).
 */
class SatuDataApiService
{
    /** Aturan nama organisasi dan dataset di CKAN. */
    public const ORGANIZATION_PATTERN = '/^[a-z0-9_-]{2,100}$/';

    public const DATASET_PATTERN = '/^[a-z0-9_-]{2,100}$/';

    private const ORGANIZATION_PAGE_SIZE = 25;

    /** Batas pengaman: 10 halaman = 250 organisasi. */
    private const ORGANIZATION_MAX_PAGES = 10;

    /**
     * Dataset terbaru (urut waktu diperbarui), opsional untuk satu organisasi. Tidak pernah melempar exception.
     *
     * @return list<DatasetItem>
     */
    public function latest(?string $organization = null, int $limit = 6): array
    {
        if ($organization !== null && ! preg_match(self::ORGANIZATION_PATTERN, $organization)) {
            Log::warning('Organisasi Satu Data ditolak.', ['organization' => Str::limit($organization, 60)]);

            return [];
        }

        $limit = $this->clampLimit($limit);

        try {
            /** @var list<array{id: string, title: string, description: ?string, organization_title: string, formats: list<string>, resource_count: int, updated_at: ?string, url: string}> $rows */
            $rows = Cache::flexible(
                $this->cacheKey($organization, $limit),
                [(int) config('satudata.cache.fresh'), (int) config('satudata.cache.stale')],
                fn (): array => $this->request($organization, $limit),
            );
        } catch (Throwable $e) {
            Log::warning('Satu Data tidak dapat diakses; blok dataset kosong.', [
                'organization' => $organization,
                'error' => $e->getMessage(),
            ]);

            return [];
        }

        return array_map(DatasetItem::fromArray(...), $rows);
    }

    /**
     * Ambil ulang dari CKAN dan ganti isi cache (dipakai satudata:warm).
     *
     * Cache lama hanya diganti bila permintaan berhasil, sehingga gangguan
     * sesaat tidak menghapus data yang sudah tersimpan.
     *
     * @throws Throwable bila CKAN tidak dapat diakses atau organisasi tidak valid
     */
    public function refresh(?string $organization, int $limit): int
    {
        if ($organization !== null && ! preg_match(self::ORGANIZATION_PATTERN, $organization)) {
            throw new UnexpectedValueException('Organisasi Satu Data tidak valid.');
        }

        $limit = $this->clampLimit($limit);
        $rows = $this->request($organization, $limit);
        $key = $this->cacheKey($organization, $limit);

        Cache::forget($key);
        Cache::flexible($key, [(int) config('satudata.cache.fresh'), (int) config('satudata.cache.stale')], fn (): array => $rows);

        return count($rows);
    }

    /**
     * Daftar organisasi CKAN untuk dropdown di editor (cache sehari). Kosong bila CKAN tidak dapat diakses.
     *
     * @return list<array{name: string, title: string}>
     */
    public function organizations(): array
    {
        // Setelah gagal, jangan menunggu timeout lagi tiap kali editor dibuka.
        if (Cache::has('satudata:organizations:down')) {
            return [];
        }

        try {
            /** @var list<array{name: string, title: string}> */
            return Cache::remember('satudata:organizations', now()->plus(days: 1), function (): array {
                $organizations = [];

                // CKAN membatasi all_fields secara diam-diam (bawaan 25, ckan.group_and_organization_list_all_fields_max),
                // dan limit yang lebih besar tidak dipenuhi. Karena itu ambil per halaman sampai habis.
                for ($offset = 0; $offset < self::ORGANIZATION_PAGE_SIZE * self::ORGANIZATION_MAX_PAGES; $offset += self::ORGANIZATION_PAGE_SIZE) {
                    $page = $this->action('organization_list', [
                        'all_fields' => 'true',
                        'limit' => self::ORGANIZATION_PAGE_SIZE,
                        'offset' => $offset,
                    ]);

                    foreach ($page as $organization) {
                        if (! is_array($organization) || ! is_string($organization['name'] ?? null)
                            || ! preg_match(self::ORGANIZATION_PATTERN, $organization['name'])) {
                            continue;
                        }

                        $organizations[$organization['name']] = [
                            'name' => $organization['name'],
                            'title' => Str::limit(
                                PlainText::fromHtml($organization['title'] ?? $organization['display_name'] ?? null) ?? $organization['name'],
                                120,
                            ),
                        ];
                    }

                    if (count($page) < self::ORGANIZATION_PAGE_SIZE) {
                        break;
                    }
                }

                $organizations = array_values($organizations);
                usort($organizations, fn (array $a, array $b): int => strcasecmp($a['title'], $b['title']));

                return $organizations;
            });
        } catch (Throwable $e) {
            Log::warning('Daftar organisasi Satu Data tidak dapat diambil.', ['error' => $e->getMessage()]);
            Cache::put('satudata:organizations:down', true, now()->plus(minutes: 1));

            return [];
        }
    }

    /**
     * Halaman daftar dataset di portal Satu Data untuk pengunjung.
     */
    public function indexUrl(?string $organization): string
    {
        $url = config('satudata.portal_url').'/search';

        return $organization !== null && preg_match(self::ORGANIZATION_PATTERN, $organization)
            ? $url.'?org='.rawurlencode($organization)
            : $url;
    }

    private function clampLimit(int $limit): int
    {
        return max(1, min($limit, (int) config('satudata.max_items')));
    }

    private function cacheKey(?string $organization, int $limit): string
    {
        return 'satudata:datasets:'.($organization ?? '_all').":{$limit}";
    }

    /**
     * @return list<array{id: string, title: string, description: ?string, organization_title: string, formats: list<string>, resource_count: int, updated_at: ?string, url: string}>
     */
    private function request(?string $organization, int $limit): array
    {
        $query = [
            'rows' => $limit,
            'sort' => 'metadata_modified desc',
            'include_private' => 'false',
        ];

        if ($organization !== null) {
            // Slug sudah lolos pola, jadi aman diapit tanda kutip di query Solr.
            $query['fq'] = 'organization:"'.$organization.'"';
        }

        $result = $this->action('package_search', $query);
        $datasets = $result['results'] ?? null;

        if (! is_array($datasets)) {
            throw new UnexpectedValueException('Respons Satu Data tidak memuat daftar dataset.');
        }

        return array_values(array_filter(array_map($this->normalize(...), $datasets)));
    }

    /**
     * Panggil satu CKAN action dan kembalikan isi `result`.
     *
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     */
    private function action(string $action, array $query): array
    {
        $body = $this->client()->get("/api/3/action/{$action}", $query)->throw()->json();

        if (! is_array($body) || ($body['success'] ?? false) !== true || ! is_array($body['result'] ?? null)) {
            throw new UnexpectedValueException("Respons CKAN {$action} tidak berhasil.");
        }

        return $body['result'];
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('satudata.ckan_url'))
            // Jangan ikuti redirect: server tidak boleh diarahkan ke host lain/internal (SSRF, A01).
            ->withoutRedirecting()
            ->acceptJson()
            ->withUserAgent('MosoPortal/3 (+'.config('app.url').')')
            ->connectTimeout((int) config('satudata.connect_timeout'))
            ->timeout((int) config('satudata.timeout'))
            // GET aman diulang: hanya untuk gangguan koneksi, error server, dan 429.
            ->retry([200, 500], 0, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException
                    && ($exception->response->serverError() || $exception->response->status() === 429)));
    }

    /**
     * @param  mixed  $dataset  Satu item dari package_search
     * @return array{id: string, title: string, description: ?string, organization_title: string, formats: list<string>, resource_count: int, updated_at: ?string, url: string}|null
     */
    private function normalize(mixed $dataset): ?array
    {
        if (! is_array($dataset) || ! is_string($dataset['id'] ?? null)) {
            return null;
        }

        $name = $dataset['name'] ?? null;
        $organization = is_array($dataset['organization'] ?? null) ? $dataset['organization'] : [];
        $organizationName = $organization['name'] ?? null;
        $title = PlainText::fromHtml($dataset['title'] ?? null);

        // Tanpa slug dataset dan organisasi yang valid, tautan portal tidak bisa dirakit.
        if ($title === null
            || ! is_string($name) || ! preg_match(self::DATASET_PATTERN, $name)
            || ! is_string($organizationName) || ! preg_match(self::ORGANIZATION_PATTERN, $organizationName)) {
            return null;
        }

        $resources = array_values(array_filter(
            is_array($dataset['resources'] ?? null) ? $dataset['resources'] : [],
            is_array(...),
        ));

        $formats = [];

        foreach ($resources as $resource) {
            $format = PlainText::fromHtml($resource['format'] ?? null);

            if ($format !== null) {
                $formats[Str::upper(Str::limit($format, 10, ''))] = true;
            }
        }

        $description = PlainText::fromMarkdown($dataset['notes'] ?? null);

        return [
            'id' => $dataset['id'],
            'title' => Str::limit($title, 200),
            'description' => $description !== null ? Str::limit($description, 219, '…') : null,
            'organization_title' => Str::limit(PlainText::fromHtml($organization['title'] ?? null) ?? $organizationName, 120),
            'formats' => array_slice(array_map(strval(...), array_keys($formats)), 0, 4),
            'resource_count' => count($resources),
            // CKAN mengirim waktu UTC tanpa zona.
            'updated_at' => $this->timestamp($dataset['metadata_modified'] ?? null),
            'url' => config('satudata.portal_url')."/@{$organizationName}/{$name}",
        ];
    }

    private function timestamp(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'UTC')->setTimezone(config('app.timezone'))->toIso8601String();
        } catch (Throwable) {
            return null;
        }
    }
}
