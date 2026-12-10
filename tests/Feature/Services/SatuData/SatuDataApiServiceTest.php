<?php

use App\Services\SatuData\SatuDataApiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    fakeSatuDataHost();
});

it('returns plain-text datasets with portal links built from slugs', function () {
    Http::fake(['ckan.test/api/3/action/package_search*' => Http::response(ckanResponse([
        'count' => 1,
        'results' => [ckanDataset('jumlah-penduduk', 'Jumlah <b>Penduduk</b>', '2026-09-24T22:15:19.113972')],
    ]))]);

    $items = app(SatuDataApiService::class)->latest('dinas-kesehatan', 6);

    expect($items)->toHaveCount(1);
    expect($items[0]->title)->toBe('Jumlah Penduduk')
        ->and($items[0]->description)->toBe('Jumlah penduduk per kecamatan.')
        ->and($items[0]->organizationTitle)->toBe('Dinas Kesehatan')
        ->and($items[0]->formats)->toBe(['XLSX', 'CSV'])
        ->and($items[0]->resourceCount)->toBe(3)
        ->and($items[0]->url)->toBe('https://portal.test/@dinas-kesehatan/jumlah-penduduk')
        // 22:15 UTC = 05:15 WIB keesokan harinya.
        ->and($items[0]->updatedAt?->format('Y-m-d H:i'))->toBe('2026-09-25 05:15');

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://ckan.test/api/3/action/package_search')
        && $request['fq'] === 'organization:"dinas-kesehatan"'
        && (int) $request['rows'] === 6
        && $request['sort'] === 'metadata_modified desc'
        && $request['include_private'] === 'false');
});

it('does not filter by organization when none is given', function () {
    Http::fake(['ckan.test/*' => Http::response(ckanResponse(['results' => []]))]);

    expect(app(SatuDataApiService::class)->latest())->toBe([]);

    Http::assertSent(fn (Request $request) => ! isset($request['fq']));
});

it('limits the description to 220 plain characters and the formats to four', function () {
    Http::fake(['ckan.test/*' => Http::response(ckanResponse(['results' => [
        ckanDataset('besar', 'Besar', '2026-09-24T00:00:00', [
            'notes' => '# Judul'."\n\n".str_repeat('kata ', 100),
            'resources' => [['format' => 'csv'], ['format' => 'xlsx'], ['format' => 'json'], ['format' => 'pdf'], ['format' => 'xml']],
        ]),
    ]]))]);

    $item = app(SatuDataApiService::class)->latest()[0];

    expect(mb_strlen((string) $item->description))->toBeLessThanOrEqual(220)
        ->and($item->description)->not->toContain('#')
        ->and($item->formats)->toBe(['CSV', 'XLSX', 'JSON', 'PDF']);
});

it('drops datasets whose slugs cannot build a safe portal link', function () {
    Http::fake(['ckan.test/*' => Http::response(ckanResponse(['results' => [
        ckanDataset('../admin', 'Slug dataset buruk', '2026-09-24T00:00:00'),
        ckanDataset('slug-baik', 'Organisasi buruk', '2026-09-24T00:00:00', ['organization' => ['name' => 'https://evil.test']]),
        ckanDataset('tanpa-org', 'Tanpa organisasi', '2026-09-24T00:00:00', ['organization' => ['name' => '']]),
        ckanDataset('lolos', 'Lolos', '2026-09-24T00:00:00'),
    ]]))]);

    $items = app(SatuDataApiService::class)->latest();

    expect($items)->toHaveCount(1)->and($items[0]->title)->toBe('Lolos');
});

it('never sends a request for an invalid organization', function (string $organization) {
    Http::fake();

    expect(app(SatuDataApiService::class)->latest($organization))->toBe([]);

    Http::assertNothingSent();
})->with(['../admin', 'x" OR organization:"y', 'https://evil.test', 'DINAS', 'a', '']);

it('does not follow redirects away from CKAN', function () {
    Log::spy();

    Http::fake([
        'ckan.test/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']),
        '*' => Http::response(ckanResponse(['results' => [ckanDataset('x-y', 'Tidak boleh sampai sini', '2026-09-24T00:00:00')]])),
    ]);

    expect(app(SatuDataApiService::class)->latest())->toBe([]);

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '169.254.169.254'));
});

it('returns an empty list without caching when CKAN fails or reports no success', function () {
    Log::spy();

    Http::fake(['ckan.test/*' => Http::sequence()
        ->push([], 500)->push([], 500)->push([], 500)
        ->push(['success' => false, 'error' => ['message' => 'Gagal']])
        ->push(ckanResponse(['results' => [ckanDataset('pulih', 'Sudah pulih', '2026-09-24T00:00:00')]])),
    ]);

    $service = app(SatuDataApiService::class);

    expect($service->latest())->toBe([]);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'tidak dapat diakses'));

    expect($service->latest())->toBe([]);
    expect($service->latest())->toHaveCount(1);
});

it('serves repeated requests from the cache', function () {
    Http::fake(['ckan.test/*' => Http::response(ckanResponse(['results' => [ckanDataset('a-b', 'Data', '2026-09-24T00:00:00')]]))]);

    $service = app(SatuDataApiService::class);
    $service->latest('dinas-kesehatan', 4);
    $service->latest('dinas-kesehatan', 4);

    Http::assertSentCount(1);
});

it('lists organizations for the editor and caches them for a day', function () {
    Http::fake(['ckan.test/api/3/action/organization_list*' => Http::response(ckanResponse([
        ['name' => 'dinas-perhubungan', 'title' => 'Dinas Perhubungan'],
        ['name' => 'badan-keuangan', 'title' => 'Badan <i>Keuangan</i>'],
        ['name' => '../evil', 'title' => 'Bukan slug'],
    ]))]);

    $service = app(SatuDataApiService::class);

    expect($service->organizations())->toBe([
        ['name' => 'badan-keuangan', 'title' => 'Badan Keuangan'],
        ['name' => 'dinas-perhubungan', 'title' => 'Dinas Perhubungan'],
    ]);
    $service->organizations();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['all_fields'] === 'true' && (int) $request['limit'] === 25 && (int) $request['offset'] === 0);
});

it('pages through organizations because CKAN silently caps all_fields at 25', function () {
    $page = fn (int $from, int $count): array => array_map(
        fn (int $i): array => ['name' => sprintf('dinas-%02d', $i), 'title' => sprintf('Dinas %02d', $i)],
        range($from, $from + $count - 1),
    );

    Http::fake(['ckan.test/api/3/action/organization_list*' => Http::sequence()
        ->push(ckanResponse($page(1, 25)))
        ->push(ckanResponse($page(26, 6))),
    ]);

    $organizations = app(SatuDataApiService::class)->organizations();

    expect($organizations)->toHaveCount(31)
        ->and($organizations[30]['name'])->toBe('dinas-31');

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => (int) $request['offset'] === 25);
});

it('returns no organizations when CKAN is unreachable', function () {
    Http::fake(['ckan.test/*' => Http::response([], 503)]);

    expect(app(SatuDataApiService::class)->organizations())->toBe([]);
});

it('builds the portal index url', function () {
    $service = app(SatuDataApiService::class);

    expect($service->indexUrl(null))->toBe('https://portal.test/search')
        ->and($service->indexUrl('dinas-kesehatan'))->toBe('https://portal.test/search?org=dinas-kesehatan')
        ->and($service->indexUrl('../evil'))->toBe('https://portal.test/search');
});
