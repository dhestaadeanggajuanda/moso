<?php

use App\Models\Page;
use App\Services\SatuData\SatuDataApiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

beforeEach(function () {
    fakeSatuDataHost();
});

/**
 * @return list<array{id: string, type: string, props: array<string, mixed>}>
 */
function satuDataBlocks(?string $organization, int $limit = 6): array
{
    return [[
        'id' => (string) Str::uuid(),
        'type' => 'SatuDataDatasets',
        'props' => ['title' => null, 'limit' => $limit, 'columns' => 3, 'organization' => $organization],
    ]];
}

it('refreshes combinations used by published pages only, once each', function () {
    Page::factory()->published()->create(['content_blocks' => satuDataBlocks('dinas-kesehatan')]);
    Page::factory()->published()->create(['content_blocks' => satuDataBlocks('dinas-kesehatan')]);
    Page::factory()->published()->create(['content_blocks' => satuDataBlocks(null, 3)]);
    Page::factory()->create(['content_blocks' => satuDataBlocks('dinas-perhubungan')]);
    Http::fake(['ckan.test/*' => Http::response(ckanResponse(['results' => [ckanDataset('a-b', 'Data', '2026-09-24T00:00:00')]]))]);

    $this->artisan('satudata:warm')->assertSuccessful();

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => ($request['fq'] ?? null) === 'organization:"dinas-kesehatan"');
    Http::assertSent(fn (Request $request) => ! isset($request['fq']) && (int) $request['rows'] === 3);
    Http::assertNotSent(fn (Request $request) => ($request['fq'] ?? null) === 'organization:"dinas-perhubungan"');
});

it('keeps the previous cache and fails when Satu Data is down', function () {
    Page::factory()->published()->create(['content_blocks' => satuDataBlocks('dinas-kesehatan')]);
    Http::fake(['ckan.test/*' => Http::sequence()
        ->push(ckanResponse(['results' => [ckanDataset('lama', 'Data lama', '2026-09-24T00:00:00')]]))
        ->whenEmpty(Http::response([], 503)),
    ]);

    $service = app(SatuDataApiService::class);
    expect($service->latest('dinas-kesehatan', 6))->toHaveCount(1);

    $this->artisan('satudata:warm')->assertFailed();

    expect($service->latest('dinas-kesehatan', 6)[0]->title)->toBe('Data lama');
});

it('does nothing when no published page uses the block', function () {
    Page::factory()->published()->create(['content_blocks' => []]);
    Http::fake();

    $this->artisan('satudata:warm')->assertSuccessful();

    Http::assertNothingSent();
});
