<?php

use App\Services\PageBuilder\Blocks\JdihProdukHukumBlock;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    fakeJdihHost();
});

it('fills the defaults and drops unknown props', function () {
    $props = app(JdihProdukHukumBlock::class)->normalize(['limit' => '3', 'jenis' => '', 'site_url' => 'https://evil.test']);

    expect($props)->toBe(['title' => 'Produk Hukum Terbaru', 'limit' => 3, 'jenis' => null, 'status' => 'berlaku']);
});

it('keeps an explicit empty status as "all statuses"', function () {
    expect(app(JdihProdukHukumBlock::class)->normalize(['status' => null])['status'])->toBeNull();
});

it('validates the props', function (array $props, bool $valid) {
    $block = app(JdihProdukHukumBlock::class);

    expect(Validator::make(array_replace($block->defaults(), $props), $block->rules())->passes())->toBe($valid);
})->with([
    'bawaan' => [[], true],
    'jenis sah' => [['jenis' => 'peraturan-walikota'], true],
    'status dicabut' => [['status' => 'dicabut'], true],
    'semua status' => [['status' => null], true],
    'limit di bawah 1' => [['limit' => 0], false],
    'limit di atas 10' => [['limit' => 11], false],
    'jenis url' => [['jenis' => 'https://evil.test'], false],
    'status asing' => [['status' => 'rahasia'], false],
]);

it('hydrates the items and the JDIH index link', function () {
    Http::fake(['jdih.test/*' => Http::response(['data' => [jdihDocument(5, 'Penetapan Program')]])]);

    $data = app(JdihProdukHukumBlock::class)->hydrate(['jenis' => 'peraturan-walikota', 'status' => 'berlaku', 'limit' => 2]);

    expect($data['items'])->toHaveCount(1)
        ->and($data['items'][0]['url'])->toBe('https://jdih.test/dokumen/5')
        ->and($data['index_url'])->toBe('https://jdih.test/dokumen?jenis=peraturan-walikota');

    Http::assertSent(fn (Request $request) => $request['jenis'] === 'peraturan-walikota' && (int) $request['per_page'] === 2);
});

it('still links to JDIH with no items when the API is down', function () {
    Http::fake(['jdih.test/*' => Http::response([], 503)]);

    $data = app(JdihProdukHukumBlock::class)->hydrate([]);

    expect($data)->toBe(['items' => [], 'index_url' => 'https://jdih.test/dokumen']);
});
