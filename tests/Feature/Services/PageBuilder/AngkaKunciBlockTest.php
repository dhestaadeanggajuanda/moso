<?php

use App\Services\PageBuilder\Blocks\AngkaKunciBlock;
use Illuminate\Support\Facades\Validator;

function angkaItem(array $override = []): array
{
    return array_replace([
        'value' => '12.480',
        'label' => 'Layanan tersedia',
        'description' => null,
        'icon' => 'layanan',
    ], $override);
}

it('keeps only known props per number and falls back to the data icon', function () {
    $props = app(AngkaKunciBlock::class)->normalize([
        'title' => '',
        'note' => ' Data per Desember 2026 ',
        'items' => [
            ['value' => ' 98% ', 'label' => ' Puas ', 'description' => '', 'icon' => 'tidak-ada', 'html' => '<b>x</b>'],
            'bukan-array',
        ],
        'api_url' => 'https://evil.test',
    ]);

    expect($props)->toBe([
        'title' => null,
        'note' => 'Data per Desember 2026',
        'items' => [
            ['value' => '98%', 'label' => 'Puas', 'description' => null, 'icon' => 'data'],
            ['value' => '', 'label' => '', 'description' => null, 'icon' => 'data'],
        ],
    ]);
});

it('starts with one empty number that cannot be saved until filled in', function () {
    $block = app(AngkaKunciBlock::class);

    expect($block->defaults()['items'])->toHaveCount(1)
        ->and(Validator::make($block->defaults(), $block->rules())->passes())->toBeFalse();
});

it('validates the props', function (array $props, bool $valid) {
    $block = app(AngkaKunciBlock::class);
    $filled = ['title' => null, 'note' => null, 'items' => [angkaItem()]];

    expect(Validator::make(array_replace($filled, $props), $block->rules())->passes())->toBe($valid);
})->with([
    'satu angka' => [[], true],
    'dengan catatan' => [['note' => 'Data per Desember 2026'], true],
    'catatan terlalu panjang' => [['note' => str_repeat('a', 141)], false],
    'tanpa angka' => [['items' => []], false],
    'nilai teks bebas' => [['items' => [angkaItem(['value' => 'Rp 1,2 M'])]], true],
    'tanpa nilai' => [['items' => [angkaItem(['value' => ''])]], false],
    'nilai terlalu panjang' => [['items' => [angkaItem(['value' => str_repeat('1', 21)])]], false],
    'tanpa label' => [['items' => [angkaItem(['label' => ''])]], false],
    'label terlalu panjang' => [['items' => [angkaItem(['label' => str_repeat('a', 61)])]], false],
    'ikon asing' => [['items' => [angkaItem(['icon' => 'logo'])]], false],
    'enam angka' => [['items' => array_fill(0, 6, angkaItem())], true],
    'tujuh angka' => [['items' => array_fill(0, 7, angkaItem())], false],
]);

it('needs no dynamic data', function () {
    expect(app(AngkaKunciBlock::class)->hydrate([]))->toBeNull();
});
