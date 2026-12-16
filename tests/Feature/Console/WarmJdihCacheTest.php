<?php

use App\Models\Page;
use App\Services\Jdih\JdihApiService;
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

it('downloads the feed once and refreshes the combinations used by published pages', function () {
    Page::factory()->published()->create(['content_blocks' => jdihBlocks('peraturan-walikota')]);
    Page::factory()->published()->create(['content_blocks' => jdihBlocks('peraturan-walikota')]);
    Page::factory()->published()->create(['content_blocks' => jdihBlocks(null, null, 3)]);
    Page::factory()->create(['content_blocks' => jdihBlocks('keputusan-dprd')]);
    Http::fake(['jdih.test/*' => Http::response([jdihDocument(1, 'Perwal')])]);

    $this->artisan('jdih:warm')
        ->expectsOutputToContain('Feed JDIH: 1 dokumen')
        ->expectsOutputToContain('peraturan-walikota / berlaku (5): 1 dokumen')
        ->expectsOutputToContain('semua jenis / semua status (3): 1 dokumen')
        ->doesntExpectOutputToContain('keputusan-dprd')
        ->assertSuccessful();

    Http::assertSentCount(1);
});

it('refreshes a block saved with the old "dicabut" status under its current name', function () {
    Page::factory()->published()->create(['content_blocks' => jdihBlocks(null, 'dicabut')]);
    Http::fake(['jdih.test/*' => Http::response([jdihDocument(1, 'Sudah tidak berlaku', ['status' => 'Tidak Berlaku'])])]);

    $this->artisan('jdih:warm')->expectsOutputToContain('semua jenis / tidak-berlaku (5): 1 dokumen')->assertSuccessful();

    $sent = count(Http::recorded());
    expect(app(JdihApiService::class)->latest(null, 'tidak-berlaku', 5))->toHaveCount(1)
        ->and(count(Http::recorded()))->toBe($sent);
});

it('keeps the previous cache and fails when JDIH is down', function () {
    Page::factory()->published()->create(['content_blocks' => jdihBlocks('peraturan-walikota')]);
    Http::fake(['jdih.test/*' => Http::sequence()
        ->push([jdihDocument(1, 'Perwal lama')])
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
