<?php

use App\Services\PageBuilder\Blocks\ProfilPimpinanBlock;
use Illuminate\Support\Facades\Validator;

const PROFIL_PHOTO = 'page-builder/2026/12/0b9f2c4e-3c1d-4f7a-9a51-2f6c3b8d7e10.webp';

function profilProps(array $override = []): array
{
    return array_replace([
        'title' => null,
        'name' => 'Drs. Contoh Nama',
        'position' => 'Kepala Dinas',
        'photo_path' => null,
        'photo_alt' => null,
        'greeting' => null,
        'vision' => null,
        'missions' => [],
    ], $override);
}

it('keeps only known props, trims text, and turns blanks into null', function () {
    $props = app(ProfilPimpinanBlock::class)->normalize([
        'title' => ' ',
        'name' => ' Drs. Contoh Nama ',
        'position' => 'Kepala Dinas',
        'photo_path' => PROFIL_PHOTO,
        'photo_alt' => '',
        'greeting' => "Selamat datang.\n\nTerima kasih.",
        'vision' => ' Visi. ',
        'missions' => ['Misi satu', 7],
        'html' => '<b>x</b>',
    ]);

    expect($props)->toBe(profilProps([
        'photo_path' => PROFIL_PHOTO,
        'greeting' => "Selamat datang.\n\nTerima kasih.",
        'vision' => 'Visi.',
        'missions' => ['Misi satu', ''],
    ]));
});

it('starts with an empty name and position that cannot be saved until filled in', function () {
    $block = app(ProfilPimpinanBlock::class);

    expect($block->defaults()['name'])->toBe('')
        ->and($block->defaults()['position'])->toBe('')
        ->and(Validator::make($block->defaults(), $block->rules())->passes())->toBeFalse();
});

it('validates the props', function (array $override, bool $valid) {
    $block = app(ProfilPimpinanBlock::class);

    expect(Validator::make(profilProps($override), $block->rules())->passes())->toBe($valid);
})->with([
    'lengkap tanpa foto' => [[], true],
    'dengan foto' => [['photo_path' => PROFIL_PHOTO, 'photo_alt' => 'Kepala dinas'], true],
    'tanpa nama' => [['name' => ''], false],
    'tanpa jabatan' => [['position' => ''], false],
    'foto bukan path pustaka' => [['photo_path' => 'https://evil.test/a.webp'], false],
    'foto naik folder' => [['photo_path' => 'media/../x.webp'], false],
    'sambutan terlalu panjang' => [['greeting' => str_repeat('a', 1501)], false],
    'visi terlalu panjang' => [['vision' => str_repeat('a', 501)], false],
    'sepuluh misi' => [['missions' => array_fill(0, 10, 'Misi')], true],
    'sebelas misi' => [['missions' => array_fill(0, 11, 'Misi')], false],
    'misi kosong' => [['missions' => ['']], false],
    'misi terlalu panjang' => [['missions' => [str_repeat('a', 301)]], false],
]);

it('links the photo from the public disk, and only for a path the uploader produced', function () {
    config(['filesystems.disks.s3.url' => 'https://media.example.go.id/moso-public']);
    $block = app(ProfilPimpinanBlock::class);

    expect($block->hydrate(profilProps(['photo_path' => PROFIL_PHOTO])))
        ->toBe(['photo_url' => 'https://media.example.go.id/moso-public/'.PROFIL_PHOTO])
        ->and($block->hydrate(profilProps(['photo_path' => 'private/sakip/laporan.pdf'])))
        ->toBe(['photo_url' => null])
        ->and($block->hydrate(profilProps()))
        ->toBe(['photo_url' => null]);
});
