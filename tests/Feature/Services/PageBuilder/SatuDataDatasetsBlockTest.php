<?php

use App\Services\PageBuilder\Blocks\SatuDataDatasetsBlock;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    fakeSatuDataHost();
});

it('fills the defaults and drops unknown props', function () {
    $props = app(SatuDataDatasetsBlock::class)->normalize(['limit' => '4', 'organization' => '', 'api_url' => 'https://evil.test']);

    expect($props)->toBe(['title' => 'Data Terbuka', 'limit' => 4, 'columns' => 3, 'organization' => null]);
});

it('validates the props', function (array $props, bool $valid) {
    $block = app(SatuDataDatasetsBlock::class);

    expect(Validator::make(array_replace($block->defaults(), $props), $block->rules())->passes())->toBe($valid);
})->with([
    'bawaan' => [[], true],
    'organisasi sah' => [['organization' => 'dinas-kesehatan'], true],
    'limit di bawah 1' => [['limit' => 0], false],
    'limit di atas 12' => [['limit' => 13], false],
    'kolom 4 tidak ada' => [['columns' => 4], false],
    'organisasi url' => [['organization' => 'https://evil.test'], false],
]);

it('hydrates the items and the portal index link', function () {
    Http::fake(['ckan.test/*' => Http::response(ckanResponse(['results' => [
        ckanDataset('jumlah-penduduk', 'Jumlah Penduduk', '2026-09-24T00:00:00'),
    ]]))]);

    $data = app(SatuDataDatasetsBlock::class)->hydrate(['organization' => 'dinas-kesehatan', 'limit' => 2]);

    expect($data['items'])->toHaveCount(1)
        ->and($data['items'][0]['title'])->toBe('Jumlah Penduduk')
        ->and($data['items'][0]['url'])->toBe('https://portal.test/@dinas-kesehatan/jumlah-penduduk')
        ->and($data['index_url'])->toBe('https://portal.test/search?org=dinas-kesehatan');

    Http::assertSent(fn (Request $request) => $request['fq'] === 'organization:"dinas-kesehatan"' && (int) $request['rows'] === 2);
});

it('still links to the portal with no items when CKAN is down', function () {
    Http::fake(['ckan.test/*' => Http::response([], 503)]);

    $data = app(SatuDataDatasetsBlock::class)->hydrate([]);

    expect($data)->toBe(['items' => [], 'index_url' => 'https://portal.test/search']);
});
