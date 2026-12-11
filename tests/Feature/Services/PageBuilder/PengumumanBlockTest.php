<?php

use App\Services\PageBuilder\Blocks\PengumumanBlock;
use Illuminate\Support\Facades\Validator;

it('fills the defaults and drops unknown props', function () {
    $props = app(PengumumanBlock::class)->normalize(['title' => 'Libur', 'html' => '<b>x</b>', 'level' => 'darurat']);

    expect($props)->toBe([
        'title' => 'Libur',
        'body' => 'Tulis isi pengumuman di sini.',
        'level' => 'info',
        'link_label' => null,
        'link_url' => null,
        'expires_on' => null,
    ]);
});

it('drops a half-filled link', function () {
    $props = app(PengumumanBlock::class)->normalize(['link_label' => 'Klik', 'link_url' => '']);

    expect($props['link_label'])->toBeNull()
        ->and($props['link_url'])->toBeNull();
});

it('validates the props', function (array $props, bool $valid) {
    $block = app(PengumumanBlock::class);

    expect(Validator::make(array_replace($block->defaults(), $props), $block->rules())->passes())->toBe($valid);
})->with([
    'bawaan' => [[], true],
    'penting dengan tautan dan tanggal' => [['level' => 'penting', 'link_label' => 'Baca', 'link_url' => '/berita', 'expires_on' => '2026-12-31'], true],
    'tautan https' => [['link_label' => 'Baca', 'link_url' => 'https://contoh.go.id/a'], true],
    'tautan javascript' => [['link_label' => 'Baca', 'link_url' => 'javascript:alert(1)'], false],
    'tautan protocol-relative' => [['link_label' => 'Baca', 'link_url' => '//evil.test'], false],
    'tautan tanpa teks' => [['link_url' => '/berita'], false],
    'teks tanpa tautan' => [['link_label' => 'Baca'], false],
    'tingkat asing' => [['level' => 'darurat'], false],
    'tanggal format lain' => [['expires_on' => '31-12-2026'], false],
    'isi terlalu panjang' => [['body' => str_repeat('a', 501)], false],
    'tanpa judul' => [['title' => ''], false],
]);

it('is active without an expiry date', function () {
    expect(app(PengumumanBlock::class)->hydrate([]))->toBe(['active' => true]);
});

it('stays active through the whole expiry day and expires after it', function () {
    $block = app(PengumumanBlock::class);

    $this->travelTo(now()->setTimezone('Asia/Pontianak')->setDate(2026, 12, 31)->setTime(23, 30));
    expect($block->hydrate(['expires_on' => '2026-12-31']))->toBe(['active' => true]);

    $this->travelTo(now()->setTimezone('Asia/Pontianak')->setDate(2027, 1, 1)->setTime(0, 5));
    expect($block->hydrate(['expires_on' => '2026-12-31']))->toBe(['active' => false]);
});
