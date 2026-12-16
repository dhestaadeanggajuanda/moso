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

it('turns the status saved by the old JDIH source into its current name', function () {
    $block = app(JdihProdukHukumBlock::class);

    expect($block->normalize(['status' => 'dicabut'])['status'])->toBe('tidak-berlaku')
        ->and($block->normalize(['status' => 'tidak-berlaku'])['status'])->toBe('tidak-berlaku')
        ->and($block->normalize(['status' => 'berlaku'])['status'])->toBe('berlaku');
});

it('validates the props', function (array $props, bool $valid) {
    $block = app(JdihProdukHukumBlock::class);

    expect(Validator::make(array_replace($block->defaults(), $props), $block->rules())->passes())->toBe($valid);
})->with([
    'bawaan' => [[], true],
    'jenis sah' => [['jenis' => 'peraturan-walikota'], true],
    'status tidak berlaku' => [['status' => 'tidak-berlaku'], true],
    'status dicabut (blok lama)' => [['status' => 'dicabut'], true],
    'semua status' => [['status' => null], true],
    'limit di bawah 1' => [['limit' => 0], false],
    'limit di atas 10' => [['limit' => 11], false],
    'jenis url' => [['jenis' => 'https://evil.test'], false],
    'status asing' => [['status' => 'rahasia'], false],
]);

it('hydrates the items and the JDIH listing link', function () {
    Http::fake(['jdih.test/*' => Http::response([jdihDocument(5, 'Penetapan Program', ['urlDetailPeraturan' => 'https://jdih.test/dokumen/5-penetapan-program'])])]);

    $data = app(JdihProdukHukumBlock::class)->hydrate(['jenis' => 'peraturan-walikota', 'status' => 'berlaku', 'limit' => 2]);

    expect($data['items'])->toHaveCount(1)
        ->and($data['items'][0]['url'])->toBe('https://jdih.test/dokumen/5-penetapan-program')
        ->and($data['items'][0]['status'])->toBe('berlaku')
        ->and($data['index_url'])->toBe('https://jdih.test/dokumen/index?DokumenSearch%5Bjenis_peraturan%5D=PERATURAN+WALIKOTA');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://jdih.test/feed/document.json');
});

it('still shows documents for a block saved with the old "dicabut" status', function () {
    Http::fake(['jdih.test/*' => Http::response([
        jdihDocument(1, 'Masih berlaku'),
        jdihDocument(2, 'Sudah tidak berlaku', ['status' => 'Tidak Berlaku']),
    ])]);

    $data = app(JdihProdukHukumBlock::class)->hydrate(['status' => 'dicabut']);

    expect(collect($data['items'])->pluck('title')->all())->toBe(['Sudah tidak berlaku']);
});

it('still links to JDIH with no items when the feed is down', function () {
    Http::fake(['jdih.test/*' => Http::response([], 503)]);

    $data = app(JdihProdukHukumBlock::class)->hydrate([]);

    expect($data)->toBe(['items' => [], 'index_url' => 'https://jdih.test/dokumen/peraturan']);
});
