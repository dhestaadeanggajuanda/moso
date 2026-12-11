<?php

use App\Services\PageBuilder\Blocks\FaqBlock;
use Illuminate\Support\Facades\Validator;

it('keeps only question and answer per item and drops unknown props', function () {
    $props = app(FaqBlock::class)->normalize([
        'title' => '',
        'items' => [['question' => 'Jam layanan?', 'answer' => 'Senin sampai Jumat.', 'html' => '<b>x</b>'], 'bukan-array'],
        'api_url' => 'https://evil.test',
    ]);

    expect($props)->toBe([
        'title' => null,
        'items' => [
            ['question' => 'Jam layanan?', 'answer' => 'Senin sampai Jumat.'],
            ['question' => '', 'answer' => ''],
        ],
    ]);
});

it('starts with one empty item that cannot be saved until filled in', function () {
    $block = app(FaqBlock::class);

    expect($block->defaults()['items'])->toHaveCount(1)
        ->and(Validator::make($block->defaults(), $block->rules())->passes())->toBeFalse();
});

it('validates the props', function (array $props, bool $valid) {
    $block = app(FaqBlock::class);
    $filled = ['title' => null, 'items' => [['question' => 'Apa?', 'answer' => 'Ini.']]];

    expect(Validator::make(array_replace($filled, $props), $block->rules())->passes())->toBe($valid);
})->with([
    'satu butir' => [[], true],
    'tanpa butir' => [['items' => []], false],
    'pertanyaan kosong' => [['items' => [['question' => '', 'answer' => 'Ini.']]], false],
    'jawaban kosong' => [['items' => [['question' => 'Apa?', 'answer' => '']]], false],
    'pertanyaan terlalu panjang' => [['items' => [['question' => str_repeat('a', 201), 'answer' => 'Ini.']]], false],
    'jawaban terlalu panjang' => [['items' => [['question' => 'Apa?', 'answer' => str_repeat('a', 2001)]]], false],
    'dua puluh butir' => [['items' => array_fill(0, 20, ['question' => 'Apa?', 'answer' => 'Ini.'])], true],
    'dua puluh satu butir' => [['items' => array_fill(0, 21, ['question' => 'Apa?', 'answer' => 'Ini.'])], false],
]);

it('needs no dynamic data', function () {
    expect(app(FaqBlock::class)->hydrate([]))->toBeNull();
});
