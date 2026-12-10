<?php

use App\Models\Page;
use App\Services\Jdih\JdihApiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

beforeEach(function () {
    fakeJdihHost();
});

/**
 * @return list<array{id: string, type: string, props: array<string, mixed>}>
 */
function jdihBlocks(?string $jenis, ?string $status = 'berlaku', int $limit = 5): array
{
    return [[
        'id' => (string) Str::uuid(),
        'type' => 'JdihProdukHukum',
        'props' => ['title' => null, 'limit' => $limit, 'jenis' => $jenis, 'status' => $status],
    ]];
}

it('refreshes combinations used by published pages only, once each', function () {
    Page::factory()->published()->create(['content_blocks' => jdihBlocks('peraturan-walikota')]);
    Page::factory()->published()->create(['content_blocks' => jdihBlocks('peraturan-walikota')]);
    Page::factory()->published()->create(['content_blocks' => jdihBlocks(null, null, 3)]);
    Page::factory()->create(['content_blocks' => jdihBlocks('keputusan-dprd')]);
    Http::fake(['jdih.test/*' => Http::response(['data' => [jdihDocument(1, 'Perwal')]])]);

    $this->artisan('jdih:warm')->assertSuccessful();

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => ($request['jenis'] ?? null) === 'peraturan-walikota' && $request['status'] === 'berlaku');
    Http::assertSent(fn (Request $request) => ! isset($request['jenis']) && ! isset($request['status']) && (int) $request['per_page'] === 3);
    Http::assertNotSent(fn (Request $request) => ($request['jenis'] ?? null) === 'keputusan-dprd');
});

it('keeps the previous cache and fails when JDIH is down', function () {
    Page::factory()->published()->create(['content_blocks' => jdihBlocks('peraturan-walikota')]);
    Http::fake(['jdih.test/*' => Http::sequence()
        ->push(['data' => [jdihDocument(1, 'Perwal lama')]])
        ->whenEmpty(Http::response([], 503)),
    ]);

    $service = app(JdihApiService::class);
    expect($service->latest('peraturan-walikota', 'berlaku', 5))->toHaveCount(1);

    $this->artisan('jdih:warm')->assertFailed();

    expect($service->latest('peraturan-walikota', 'berlaku', 5)[0]->title)->toBe('Perwal lama');
});

it('does nothing when no published page uses the block', function () {
    Page::factory()->published()->create(['content_blocks' => []]);
    Http::fake();

    $this->artisan('jdih:warm')->assertSuccessful();

    Http::assertNothingSent();
});
