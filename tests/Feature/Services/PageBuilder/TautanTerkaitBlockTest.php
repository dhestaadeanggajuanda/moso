<?php

use App\Services\PageBuilder\Blocks\TautanTerkaitBlock;
use Illuminate\Support\Facades\Validator;

function tautanItem(array $override = []): array
{
    return array_replace([
        'label' => 'JDIH DPRD',
        'url' => 'https://jdih.example.go.id',
        'description' => null,
        'icon' => 'hukum',
    ], $override);
}

it('keeps only known props per link and falls back to the site icon', function () {
    $props = app(TautanTerkaitBlock::class)->normalize([
        'title' => '',
        'items' => [
            ['label' => ' JDIH ', 'url' => ' /dokumen ', 'description' => '', 'icon' => 'tidak-ada', 'html' => '<b>x</b>'],
            'bukan-array',
        ],
        'api_url' => 'https://evil.test',
    ]);

    expect($props)->toBe([
        'title' => null,
        'items' => [
            ['label' => 'JDIH', 'url' => '/dokumen', 'description' => null, 'icon' => 'situs'],
            ['label' => '', 'url' => '', 'description' => null, 'icon' => 'situs'],
        ],
    ]);
});

it('ships a valid default so a fresh block can be saved', function () {
    $block = app(TautanTerkaitBlock::class);

    expect(Validator::make($block->defaults(), $block->rules())->passes())->toBeTrue();
});

it('validates the props', function (array $props, bool $valid) {
    $block = app(TautanTerkaitBlock::class);
    $filled = ['title' => null, 'items' => [tautanItem()]];

    expect(Validator::make(array_replace($filled, $props), $block->rules())->passes())->toBe($valid);
})->with([
    'satu tautan' => [[], true],
    'tanpa tautan' => [['items' => []], false],
    'tautan internal' => [['items' => [tautanItem(['url' => '/layanan'])]], true],
    'tautan http' => [['items' => [tautanItem(['url' => 'http://situs.example.go.id'])]], true],
    'tautan javascript' => [['items' => [tautanItem(['url' => 'javascript:alert(1)'])]], false],
    'tautan data' => [['items' => [tautanItem(['url' => 'data:text/html,x'])]], false],
    'tautan tanpa skema' => [['items' => [tautanItem(['url' => 'evil.test'])]], false],
    'tanpa alamat' => [['items' => [tautanItem(['url' => ''])]], false],
    'tanpa nama' => [['items' => [tautanItem(['label' => ''])]], false],
    'nama terlalu panjang' => [['items' => [tautanItem(['label' => str_repeat('a', 61)])]], false],
    'keterangan terlalu panjang' => [['items' => [tautanItem(['description' => str_repeat('a', 141)])]], false],
    'ikon asing' => [['items' => [tautanItem(['icon' => 'logo-pihak-ketiga'])]], false],
    'dua belas tautan' => [['items' => array_fill(0, 12, tautanItem())], true],
    'tiga belas tautan' => [['items' => array_fill(0, 13, tautanItem())], false],
]);

it('needs no dynamic data', function () {
    expect(app(TautanTerkaitBlock::class)->hydrate([]))->toBeNull();
});
