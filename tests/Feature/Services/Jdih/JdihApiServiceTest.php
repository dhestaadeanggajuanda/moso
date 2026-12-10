<?php

use App\Services\Jdih\JdihApiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    fakeJdihHost();
});

it('returns plain-text legal documents with links built from the id', function () {
    Http::fake(['jdih.test/api/v1/dokumen*' => Http::response(['data' => [
        jdihDocument(5, 'Penetapan <script>alert(1)</script>Program &amp; Anggaran'),
    ], 'meta' => []])]);

    $items = app(JdihApiService::class)->latest('peraturan-walikota', 'berlaku', 5);

    expect($items)->toHaveCount(1);
    expect($items[0]->title)->toBe('Penetapan alert(1)Program & Anggaran')
        ->and($items[0]->jenis)->toBe('Peraturan Walikota')
        ->and($items[0]->nomor)->toBe('8')
        ->and($items[0]->tahun)->toBe(2026)
        ->and($items[0]->status)->toBe('berlaku')
        ->and($items[0]->enactedAt)->toBe('2026-10-29')
        ->and($items[0]->url)->toBe('https://jdih.test/dokumen/5');

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://jdih.test/api/v1/dokumen')
        && $request['tipe'] === 'peraturan'
        && $request['sort'] === 'terbaru'
        && (int) $request['per_page'] === 5
        && $request['jenis'] === 'peraturan-walikota'
        && $request['status'] === 'berlaku');
});

it('omits the jenis and status filters when they are empty', function () {
    Http::fake(['jdih.test/*' => Http::response(['data' => []])]);

    expect(app(JdihApiService::class)->latest(null, null))->toBe([]);

    Http::assertSent(fn (Request $request) => ! isset($request['jenis']) && ! isset($request['status']));
});

it('drops documents with an unsafe id or no title, and blanks unknown statuses and dates', function () {
    Http::fake(['jdih.test/*' => Http::response(['data' => [
        jdihDocument('../../admin', 'ID berbahaya'),
        jdihDocument('12abc', 'ID bukan angka'),
        jdihDocument(7, '   '),
        jdihDocument(8, 'Status aneh', ['status' => 'rahasia', 'tanggal_penetapan' => '29/10/2026', 'nomor' => null]),
        jdihDocument(9, 'Tanggal tidak ada', ['tanggal_penetapan' => '2026-02-31']),
    ]])]);

    $items = app(JdihApiService::class)->latest();

    expect($items)->toHaveCount(2)
        ->and($items[0]->id)->toBe('8')
        ->and($items[0]->status)->toBeNull()
        ->and($items[0]->enactedAt)->toBeNull()
        ->and($items[0]->nomor)->toBeNull()
        ->and($items[1]->enactedAt)->toBeNull();
});

it('never sends a request for an invalid filter', function (?string $jenis, ?string $status) {
    Http::fake();

    expect(app(JdihApiService::class)->latest($jenis, $status))->toBe([]);

    Http::assertNothingSent();
})->with([
    'jenis path' => ['../admin', null],
    'jenis url' => ['https://evil.test', null],
    'jenis huruf besar' => ['PERDA', null],
    'jenis kosong' => ['', null],
    'status asing' => [null, 'rahasia'],
]);

it('does not follow redirects away from JDIH', function () {
    Log::spy();

    Http::fake([
        'jdih.test/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']),
        '*' => Http::response(['data' => [jdihDocument(1, 'Tidak boleh sampai sini')]]),
    ]);

    expect(app(JdihApiService::class)->latest())->toBe([]);

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '169.254.169.254'));
});

it('returns an empty list without caching when JDIH fails or answers with the wrong shape', function () {
    Log::spy();

    Http::fake(['jdih.test/*' => Http::sequence()
        ->push([], 500)->push([], 500)->push([], 500)
        ->push(['data' => 'bukan daftar'])
        ->push(['data' => [jdihDocument(9, 'Sudah pulih')]]),
    ]);

    $service = app(JdihApiService::class);

    expect($service->latest())->toBe([]);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'tidak dapat diakses'));

    expect($service->latest())->toBe([]);
    expect($service->latest())->toHaveCount(1);
});

it('serves repeated requests from the cache', function () {
    Http::fake(['jdih.test/*' => Http::response(['data' => [jdihDocument(1, 'Perda')]])]);

    $service = app(JdihApiService::class);
    $service->latest('perda', 'berlaku', 3);
    $service->latest('perda', 'berlaku', 3);

    Http::assertSentCount(1);
});

it('lists legal document types for the editor and caches them for a day', function () {
    Http::fake(['jdih.test/api/v1/referensi/jenis-peraturan' => Http::response(['data' => [
        ['kode' => 'peraturan-walikota', 'nama' => 'Peraturan Walikota', 'jumlah' => 1],
        ['kode' => '../evil', 'nama' => 'Bukan kode', 'jumlah' => 0],
        ['kode' => 'keputusan-dprd', 'nama' => 'Keputusan <b>DPRD</b>', 'jumlah' => 3],
    ], 'meta' => []])]);

    $service = app(JdihApiService::class);

    expect($service->jenisOptions())->toBe([
        ['kode' => 'peraturan-walikota', 'nama' => 'Peraturan Walikota'],
        ['kode' => 'keputusan-dprd', 'nama' => 'Keputusan DPRD'],
    ]);
    $service->jenisOptions();

    Http::assertSentCount(1);
});

it('returns no document types when JDIH is unreachable', function () {
    Http::fake(['jdih.test/*' => Http::response([], 503)]);

    expect(app(JdihApiService::class)->jenisOptions())->toBe([]);
});

it('builds the site index url', function () {
    $service = app(JdihApiService::class);

    expect($service->indexUrl(null))->toBe('https://jdih.test/dokumen')
        ->and($service->indexUrl('keputusan-dprd'))->toBe('https://jdih.test/dokumen?jenis=keputusan-dprd')
        ->and($service->indexUrl('../evil'))->toBe('https://jdih.test/dokumen');
});
