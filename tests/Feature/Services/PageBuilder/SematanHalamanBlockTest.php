<?php

use App\Services\PageBuilder\Blocks\SematanHalamanBlock;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    config([
        'app.url' => 'https://dev-dukcapil.singkawangkota.go.id',
        'security.csp.frame_src' => ['https://sibale.singkawangkota.go.id'],
    ]);
});

function sematan(array $override = []): array
{
    return array_replace([
        'title' => 'Grafik SiBale',
        'show_title' => true,
        'url' => 'https://sibale.singkawangkota.go.id/grafik',
        'height' => 600,
    ], $override);
}

it('keeps only known props and clamps the height', function () {
    $block = app(SematanHalamanBlock::class);

    expect($block->normalize(sematan(['title' => '  Grafik  ', 'url' => ' https://sibale.singkawangkota.go.id/g ', 'height' => '9999', 'script' => '<script>', 'show_title' => 0])))
        ->toBe(['title' => 'Grafik', 'show_title' => false, 'url' => 'https://sibale.singkawangkota.go.id/g', 'height' => 1600])
        ->and($block->normalize(sematan(['height' => 5]))['height'])->toBe(200)
        ->and($block->normalize(sematan(['height' => 'abc']))['height'])->toBe(600);
});

it('ships a valid default so a fresh block can be saved', function () {
    $block = app(SematanHalamanBlock::class);

    expect(Validator::make($block->defaults(), $block->rules())->passes())->toBeTrue();
});

it('validates the props', function (array $props, bool $valid) {
    $block = app(SematanHalamanBlock::class);

    expect(Validator::make(sematan($props), $block->rules())->passes())->toBe($valid);
})->with([
    'situs terdaftar' => [[], true],
    'tanpa alamat dan judul' => [['url' => '', 'title' => ''], true],
    'alamat tanpa judul' => [['title' => ''], false],
    'judul terlalu panjang' => [['title' => str_repeat('a', 121)], false],
    'situs belum terdaftar' => [['url' => 'https://evil.example/x'], false],
    'http' => [['url' => 'http://sibale.singkawangkota.go.id/x'], false],
    'javascript' => [['url' => 'javascript:alert(1)'], false],
    'data' => [['url' => 'data:text/html,x'], false],
    'internal' => [['url' => '/admin'], false],
    'kredensial menyamar' => [['url' => 'https://sibale.singkawangkota.go.id@evil.example/'], false],
    'tinggi minimum' => [['height' => 200], true],
    'tinggi maksimum' => [['height' => 1600], true],
    'terlalu pendek' => [['height' => 199], false],
    'terlalu tinggi' => [['height' => 1601], false],
    'tinggi bukan angka' => [['height' => 'tinggi'], false],
]);

it('tells the editor what to do when the site is not allowed', function (array $allowed, string $expected) {
    config(['security.csp.frame_src' => $allowed]);
    $block = app(SematanHalamanBlock::class);

    $errors = Validator::make(sematan(['url' => 'https://evil.example/x']), $block->rules(), $block->messages())->errors();

    expect($errors->first('url'))->toContain($expected);
})->with([
    'daftar kosong' => [[], 'Belum ada situs yang diizinkan'],
    'daftar berisi' => [['https://sibale.singkawangkota.go.id'], 'Yang diizinkan: sibale.singkawangkota.go.id'],
]);

it('hydrates nothing for an empty or unusable address', function (string $url) {
    expect(app(SematanHalamanBlock::class)->hydrate(sematan(['url' => $url])))->toBeNull();
})->with(['', 'javascript:alert(1)', '/admin', 'http://sibale.singkawangkota.go.id/x']);

it('re-checks the allowlist when rendering, so a revoked host falls back to a link', function () {
    $block = app(SematanHalamanBlock::class);

    expect($block->hydrate(sematan()))->toBe(['embeddable' => true, 'host' => 'sibale.singkawangkota.go.id']);

    config(['security.csp.frame_src' => []]);

    expect($block->hydrate(sematan()))->toBe(['embeddable' => false, 'host' => 'sibale.singkawangkota.go.id']);
});
