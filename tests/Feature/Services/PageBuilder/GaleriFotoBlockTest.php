<?php

use App\Services\PageBuilder\Blocks\GaleriFotoBlock;
use Illuminate\Support\Facades\Validator;

const GALERI_PATH_A = 'media/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10.webp';
const GALERI_PATH_B = 'articles/2026/11/1c0a3d5f-4d2e-4a8b-8b62-3a7d4c9e8f21.webp';

it('keeps only path, alt, and caption per photo and drops unknown props', function () {
    $props = app(GaleriFotoBlock::class)->normalize([
        'title' => '',
        'columns' => '9',
        'items' => [
            ['image_path' => GALERI_PATH_A, 'image_alt' => ' Kantor ', 'caption' => '', 'url' => 'https://evil.test'],
            'bukan-array',
        ],
        'api_url' => 'https://evil.test',
    ]);

    expect($props)->toBe([
        'title' => null,
        'columns' => 3,
        'items' => [
            ['image_path' => GALERI_PATH_A, 'image_alt' => 'Kantor', 'caption' => null],
            ['image_path' => '', 'image_alt' => '', 'caption' => null],
        ],
    ]);
});

it('starts with one empty photo that cannot be saved until chosen and described', function () {
    $block = app(GaleriFotoBlock::class);

    expect($block->defaults()['items'])->toHaveCount(1)
        ->and(Validator::make($block->defaults(), $block->rules())->passes())->toBeFalse();
});

it('validates the props', function (array $props, bool $valid) {
    $block = app(GaleriFotoBlock::class);
    $filled = [
        'title' => null,
        'columns' => 3,
        'items' => [['image_path' => GALERI_PATH_A, 'image_alt' => 'Kantor dinas', 'caption' => null]],
    ];

    expect(Validator::make(array_replace($filled, $props), $block->rules())->passes())->toBe($valid);
})->with([
    'satu foto' => [[], true],
    'tanpa foto' => [['items' => []], false],
    'tanpa teks alternatif' => [['items' => [['image_path' => GALERI_PATH_A, 'image_alt' => '', 'caption' => null]]], false],
    'teks alternatif terlalu panjang' => [['items' => [['image_path' => GALERI_PATH_A, 'image_alt' => str_repeat('a', 161), 'caption' => null]]], false],
    'foto belum dipilih' => [['items' => [['image_path' => null, 'image_alt' => 'Kantor', 'caption' => null]]], false],
    'path luar folder pustaka' => [['items' => [['image_path' => 'private/sakip/laporan.pdf', 'image_alt' => 'Kantor', 'caption' => null]]], false],
    'path naik folder' => [['items' => [['image_path' => 'media/../private/x.webp', 'image_alt' => 'Kantor', 'caption' => null]]], false],
    'url luar' => [['items' => [['image_path' => 'https://evil.test/a.webp', 'image_alt' => 'Kantor', 'caption' => null]]], false],
    'keterangan terlalu panjang' => [['items' => [['image_path' => GALERI_PATH_A, 'image_alt' => 'Kantor', 'caption' => str_repeat('a', 161)]]], false],
    'dua belas foto' => [['items' => array_fill(0, 12, ['image_path' => GALERI_PATH_A, 'image_alt' => 'Kantor', 'caption' => null])], true],
    'tiga belas foto' => [['items' => array_fill(0, 13, ['image_path' => GALERI_PATH_A, 'image_alt' => 'Kantor', 'caption' => null])], false],
    'kolom 4' => [['columns' => 4], true],
    'kolom 5' => [['columns' => 5], false],
]);

it('links each photo from the public disk in the same order as the props', function () {
    config(['filesystems.disks.s3.url' => 'https://media.example.go.id/moso-public']);

    $data = app(GaleriFotoBlock::class)->hydrate([
        'title' => null,
        'columns' => 3,
        'items' => [
            ['image_path' => GALERI_PATH_A, 'image_alt' => 'A', 'caption' => null],
            ['image_path' => GALERI_PATH_B, 'image_alt' => 'B', 'caption' => null],
        ],
    ]);

    expect($data)->toBe(['images' => [
        'https://media.example.go.id/moso-public/'.GALERI_PATH_A,
        'https://media.example.go.id/moso-public/'.GALERI_PATH_B,
    ]]);
});

it('never links a stored path that the uploader did not produce', function () {
    $data = app(GaleriFotoBlock::class)->hydrate([
        'items' => [
            ['image_path' => 'private/sakip/laporan.pdf', 'image_alt' => 'A'],
            ['image_path' => '', 'image_alt' => 'B'],
        ],
    ]);

    expect($data)->toBe(['images' => [null, null]]);
});
