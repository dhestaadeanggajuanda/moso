<?php

use App\Models\ESakip;
use App\Models\PublicDocument;
use App\Services\PageBuilder\Blocks\DokumenTerbaruBlock;
use Illuminate\Support\Facades\Validator;

it('fills the defaults and drops unknown props', function () {
    $props = app(DokumenTerbaruBlock::class)->normalize(['limit' => '3', 'source' => 'rahasia', 'url' => 'https://evil.test']);

    expect($props)->toBe(['title' => 'Dokumen Terbaru', 'source' => 'semua', 'limit' => 3]);
});

it('validates the props', function (array $props, bool $valid) {
    $block = app(DokumenTerbaruBlock::class);

    expect(Validator::make(array_replace($block->defaults(), $props), $block->rules())->passes())->toBe($valid);
})->with([
    'bawaan' => [[], true],
    'hanya ppid' => [['source' => 'ppid'], true],
    'hanya sakip' => [['source' => 'sakip'], true],
    'sumber asing' => [['source' => 'internal'], false],
    'limit 0' => [['limit' => 0], false],
    'limit 11' => [['limit' => 11], false],
]);

it('lists only published documents from both sources, newest first', function () {
    PublicDocument::factory()->published()->create(['title' => 'PPID lama', 'published_at' => now()->subDays(5)]);
    $sakip = ESakip::factory()->published()->create(['document_title' => 'SAKIP baru', 'published_at' => now()->subDay()]);
    PublicDocument::factory()->create(['title' => 'PPID draf']);
    ESakip::factory()->create(['document_title' => 'SAKIP draf']);

    $data = app(DokumenTerbaruBlock::class)->hydrate(['source' => 'semua', 'limit' => 5]);

    expect(array_column($data['items'], 'title'))->toBe(['SAKIP baru', 'PPID lama'])
        ->and($data['items'][0]['source'])->toBe('sakip')
        ->and($data['items'][0]['download_url'])->toBe(route('documents.sakip.download', $sakip->id))
        ->and($data['items'][0])->not->toHaveKey('sort')
        ->and(array_column($data['links'], 'url'))->toBe([route('site.ppid.index'), route('site.sakip.index')]);
});

it('limits the merged list and follows the chosen source', function () {
    PublicDocument::factory()->published()->count(3)->create();
    ESakip::factory()->published()->count(3)->create();

    $block = app(DokumenTerbaruBlock::class);

    expect($block->hydrate(['source' => 'semua', 'limit' => 4])['items'])->toHaveCount(4)
        ->and(array_unique(array_column($block->hydrate(['source' => 'ppid', 'limit' => 5])['items'], 'source')))->toBe(['ppid'])
        ->and($block->hydrate(['source' => 'sakip', 'limit' => 5])['links'])->toBe([
            ['label' => 'Semua dokumen E-SAKIP', 'url' => route('site.sakip.index')],
        ]);
});

it('never exposes storage paths, only the application download route', function () {
    PublicDocument::factory()->published()->create(['file_path' => 'ppid/2026/12/rahasia.pdf']);

    $item = app(DokumenTerbaruBlock::class)->hydrate(['source' => 'ppid', 'limit' => 1])['items'][0];

    expect(json_encode($item))->not->toContain('rahasia.pdf')
        ->and($item['download_url'])->toContain('/unduh/');
});

it('returns an empty list with links when nothing is published', function () {
    $data = app(DokumenTerbaruBlock::class)->hydrate(['source' => 'ppid', 'limit' => 5]);

    expect($data['items'])->toBe([])
        ->and($data['links'])->toHaveCount(1);
});
