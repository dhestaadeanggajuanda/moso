<?php

use App\Services\Jdih\JdihApiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    fakeJdihHost();
});

/**
 * @param  list<array<string, mixed>>  $documents
 */
function fakeJdihFeed(array $documents): void
{
    Http::fake(['jdih.test/feed/document.json' => Http::response($documents)]);
}

it('returns plain-text legal documents with links built from the id and the slug in the feed', function () {
    fakeJdihFeed([
        jdihDocument(5, 'Penetapan <script>alert(1)</script>Program &amp; Anggaran', ['urlDetailPeraturan' => 'https://jdih.test/dokumen/5-penetapan-program-anggaran']),
    ]);

    $items = app(JdihApiService::class)->latest('peraturan-walikota', 'berlaku', 5);

    expect($items)->toHaveCount(1);
    expect($items[0]->title)->toBe('Penetapan alert(1)Program & Anggaran')
        ->and($items[0]->jenis)->toBe('Peraturan Walikota')
        ->and($items[0]->nomor)->toBe('8')
        ->and($items[0]->tahun)->toBe(2026)
        ->and($items[0]->status)->toBe('berlaku')
        ->and($items[0]->enactedAt)->toBe('2026-10-29')
        ->and($items[0]->url)->toBe('https://jdih.test/dokumen/5-penetapan-program-anggaran');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://jdih.test/feed/document.json' && $request->method() === 'GET');
});

it('keeps acronyms in capitals when making the document type readable', function () {
    fakeJdihFeed([
        jdihDocument(1, 'Satu', ['jenis' => 'KEPUTUSAN DPRD']),
        jdihDocument(2, 'Dua', ['jenis' => 'UNDANG-UNDANG']),
    ]);

    $jenis = collect(app(JdihApiService::class)->latest(null, null, 10))->pluck('jenis', 'id');

    expect($jenis['1'])->toBe('Keputusan DPRD')
        ->and($jenis['2'])->toBe('Undang-Undang');
});

it('orders newest first, falling back to the promulgation date, then the year, and puts undated last', function () {
    fakeJdihFeed([
        jdihDocument(1, 'Lama', ['tanggal_penetapan' => '2020-01-01']),
        jdihDocument(2, 'Terbaru', ['tanggal_penetapan' => '2026-03-12']),
        jdihDocument(3, 'Tanggal sama, id lebih besar', ['tanggal_penetapan' => '2026-03-12']),
        jdihDocument(4, 'Hanya pengundangan', ['tanggal_penetapan' => null, 'tanggal_pengundangan' => '2024-06-01']),
        jdihDocument(5, 'Hanya tahun', ['tanggal_penetapan' => null, 'tanggal_pengundangan' => null, 'tahun_pengundangan' => '2022']),
        jdihDocument(6, 'Tanpa tanggal dan tahun', ['tanggal_penetapan' => null, 'tanggal_pengundangan' => null, 'tahun_pengundangan' => null]),
    ]);

    $titles = collect(app(JdihApiService::class)->latest(null, null, 10))->pluck('title')->all();

    expect($titles)->toBe([
        'Tanggal sama, id lebih besar',
        'Terbaru',
        'Hanya pengundangan',
        'Hanya tahun',
        'Lama',
        'Tanpa tanggal dan tahun',
    ]);
});

it('filters by type and status and limits the number of documents', function () {
    fakeJdihFeed([
        jdihDocument(1, 'Perwal berlaku', ['tanggal_penetapan' => '2026-05-01']),
        jdihDocument(2, 'Perwal dicabut', ['tanggal_penetapan' => '2026-04-01', 'status' => 'Tidak Berlaku']),
        jdihDocument(3, 'Perda berlaku', ['tanggal_penetapan' => '2026-03-01', 'jenis' => 'PERATURAN DAERAH KOTA']),
        jdihDocument(4, 'Perwal lama', ['tanggal_penetapan' => '2026-02-01']),
    ]);
    $service = app(JdihApiService::class);

    expect(collect($service->latest('peraturan-walikota', null, 10))->pluck('id')->all())->toBe(['1', '2', '4'])
        ->and(collect($service->latest('peraturan-daerah-kota', 'berlaku', 10))->pluck('id')->all())->toBe(['3'])
        ->and(collect($service->latest(null, 'berlaku', 10))->pluck('id')->all())->toBe(['1', '3', '4'])
        ->and(collect($service->latest(null, 'tidak-berlaku', 10))->pluck('id')->all())->toBe(['2'])
        ->and($service->latest(null, null, 2))->toHaveCount(2)
        ->and($service->latest(null, null, 99))->toHaveCount(4)
        ->and($service->latest('jenis-yang-tidak-ada'))->toBe([]);
});

it('treats the old "dicabut" status as "tidak-berlaku"', function () {
    fakeJdihFeed([
        jdihDocument(1, 'Berlaku'),
        jdihDocument(2, 'Dicabut', ['status' => 'Tidak Berlaku']),
    ]);

    $items = app(JdihApiService::class)->latest(null, 'dicabut', 10);

    expect($items)->toHaveCount(1)
        ->and($items[0]->id)->toBe('2')
        ->and($items[0]->status)->toBe('tidak-berlaku')
        ->and(JdihApiService::normalizeStatus('dicabut'))->toBe('tidak-berlaku')
        ->and(JdihApiService::normalizeStatus('berlaku'))->toBe('berlaku')
        ->and(JdihApiService::normalizeStatus(null))->toBeNull();
});

it('leaves out books, decisions, and drafts from "all types" but lets an editor pick them', function () {
    fakeJdihFeed([
        jdihDocument(1, 'Peraturan'),
        jdihDocument(2, 'Naskah', ['jenis' => 'NASKAH AKADEMIK']),
        jdihDocument(3, 'Buku', ['jenis' => 'BUKU HUKUM']),
        jdihDocument(4, 'Tanpa jenis', ['jenis' => null]),
    ]);
    $service = app(JdihApiService::class);

    // Tanggal sama: ID terbesar lebih dulu.
    expect(collect($service->latest(null, null, 10))->pluck('id')->all())->toBe(['4', '1'])
        ->and(collect($service->latest('naskah-akademik', null, 10))->pluck('id')->all())->toBe(['2'])
        ->and($service->latest('buku-hukum', null, 10))->toHaveCount(1);
});

it('keeps only the documents with a safe id and a link that really belongs to the JDIH site', function (array $overrides, bool $kept) {
    fakeJdihFeed([jdihDocument(7, 'Uji tautan', $overrides)]);

    expect(app(JdihApiService::class)->latest())->toHaveCount($kept ? 1 : 0);
})->with([
    'tautan sah' => [[], true],
    'tautan sah dengan huruf besar di host' => [['urlDetailPeraturan' => 'https://JDIH.test/dokumen/7-perwal'], true],
    'host lain' => [['urlDetailPeraturan' => 'https://evil.test/dokumen/7-perwal'], false],
    'subdomain host' => [['urlDetailPeraturan' => 'https://jdih.test.evil.test/dokumen/7-perwal'], false],
    'skema http' => [['urlDetailPeraturan' => 'http://jdih.test/dokumen/7-perwal'], false],
    'kredensial' => [['urlDetailPeraturan' => 'https://admin:rahasia@jdih.test/dokumen/7-perwal'], false],
    'port lain' => [['urlDetailPeraturan' => 'https://jdih.test:8443/dokumen/7-perwal'], false],
    'dengan query' => [['urlDetailPeraturan' => 'https://jdih.test/dokumen/7-perwal?next=evil'], false],
    'dengan fragmen' => [['urlDetailPeraturan' => 'https://jdih.test/dokumen/7-perwal#x'], false],
    'id berbeda dengan idData' => [['urlDetailPeraturan' => 'https://jdih.test/dokumen/8-perwal'], false],
    'tanpa slug' => [['urlDetailPeraturan' => 'https://jdih.test/dokumen/7'], false],
    'slug huruf besar' => [['urlDetailPeraturan' => 'https://jdih.test/dokumen/7-Perwal'], false],
    'path bersarang' => [['urlDetailPeraturan' => 'https://jdih.test/dokumen/7-perwal/../../admin'], false],
    'path lain' => [['urlDetailPeraturan' => 'https://jdih.test/admin/7-perwal'], false],
    'javascript' => [['urlDetailPeraturan' => 'javascript:alert(1)'], false],
    'bukan teks' => [['urlDetailPeraturan' => ['https://jdih.test/dokumen/7-perwal']], false],
    'tanpa tautan' => [['urlDetailPeraturan' => null], false],
    'id berbahaya' => [['idData' => '../../admin'], false],
    'id bukan angka' => [['idData' => '12abc'], false],
    'judul kosong' => [['judul' => '   '], false],
]);

it('blanks unknown statuses, dates, and numbers without dropping the document', function () {
    fakeJdihFeed([
        jdihDocument(8, 'Status aneh', ['status' => 'Rahasia', 'tanggal_penetapan' => '29/10/2026', 'noPeraturan' => '-', 'tahun_pengundangan' => 'dua ribu']),
        jdihDocument(9, 'Tanggal tidak ada', ['tanggal_penetapan' => '2026-02-31', 'noPeraturan' => null]),
    ]);

    $items = collect(app(JdihApiService::class)->latest(null, null, 10))->keyBy('id');

    expect($items)->toHaveCount(2)
        ->and($items['8']->status)->toBeNull()
        ->and($items['8']->enactedAt)->toBeNull()
        ->and($items['8']->nomor)->toBeNull()
        ->and($items['8']->tahun)->toBeNull()
        ->and($items['9']->enactedAt)->toBeNull()
        ->and($items['9']->nomor)->toBeNull();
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
        '*' => Http::response([jdihDocument(1, 'Tidak boleh sampai sini')]),
    ]);

    expect(app(JdihApiService::class)->latest())->toBe([]);

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '169.254.169.254'));
});

it('returns an empty list without caching when JDIH fails or answers with the wrong shape', function () {
    Log::spy();

    Http::fake(['jdih.test/*' => Http::sequence()
        ->push([], 500)->push([], 500)->push([], 500)
        ->push(['data' => 'bukan daftar'])
        ->push('<html>bukan json</html>')
        ->push([jdihDocument(9, 'Sudah pulih')]),
    ]);

    $service = app(JdihApiService::class);

    expect($service->latest())->toBe([]);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'tidak dapat diakses'));

    // Setelah gagal, percobaan berikutnya ditunda semenit; lewati penundaan itu di setiap langkah.
    $this->travel(2)->minutes();
    expect($service->latest())->toBe([]);

    $this->travel(2)->minutes();
    expect($service->latest())->toBe([]);

    $this->travel(2)->minutes();
    expect($service->latest())->toHaveCount(1);
});

it('does not make every block on a page wait for a feed that is down', function () {
    Log::spy();
    Http::fake(['jdih.test/*' => Http::sequence()
        ->push([], 503)->push([], 503)->push([], 503)
        ->push([jdihDocument(1, 'Sudah pulih')]),
    ]);
    $service = app(JdihApiService::class);

    foreach ([['peraturan-walikota', 'berlaku', 3], [null, null, 5], ['naskah-akademik', null, 2], [null, 'tidak-berlaku', 4]] as [$jenis, $status, $limit]) {
        expect($service->listing($jenis, $status, $limit)['items'])->toBe([]);
    }

    // Satu pengambilan (tiga percobaan) untuk keempat blok, bukan dua belas.
    Http::assertSentCount(3);

    // Penundaan berakhir: JDIH dicoba lagi dan, bila pulih, blok langsung terisi.
    $this->travel(2)->minutes();

    expect($service->listing(null, null, 5)['items'])->toHaveCount(1);
    Http::assertSentCount(4);
});

it('lets the warm command try again even while the feed is marked as down', function () {
    Log::spy();
    Http::fake(['jdih.test/*' => Http::sequence()->push([], 500)->push([], 500)->push([], 500)->push([jdihDocument(1, 'Pulih')])]);
    $service = app(JdihApiService::class);

    expect($service->listing()['items'])->toBe([]);
    expect(fn () => $service->refreshFeed())->not->toThrow(Exception::class);
});

it('rejects a feed larger than the limit and a feed where nothing passes validation', function () {
    Log::spy();
    config(['jdih.max_bytes' => 200]);
    fakeJdihFeed([jdihDocument(1, str_repeat('Panjang ', 50))]);

    expect(app(JdihApiService::class)->latest())->toBe([]);

    config(['jdih.max_bytes' => 8_000_000, 'jdih.site_url' => 'https://jdih.lama.test']);
    Cache::flush();

    expect(app(JdihApiService::class)->latest())->toBe([]);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => str_contains((string) ($context['error'] ?? ''), 'JDIH_SITE_URL'));
});

it('downloads the feed once for any number of blocks and serves repeats from the cache', function () {
    fakeJdihFeed([jdihDocument(1, 'Perwal'), jdihDocument(2, 'Perda', ['jenis' => 'PERATURAN DAERAH KOTA'])]);

    $service = app(JdihApiService::class);
    $service->latest('peraturan-walikota', 'berlaku', 3);
    $service->latest('peraturan-walikota', 'berlaku', 3);
    $service->latest('peraturan-daerah-kota', null, 5);
    $service->latest(null, null, 2);
    $service->jenisOptions();

    Http::assertSentCount(1);
});

it('lists the document types in the feed for the editor, most documents first', function () {
    fakeJdihFeed([
        jdihDocument(1, 'Satu', ['jenis' => 'PERATURAN DAERAH KOTA']),
        jdihDocument(2, 'Dua'),
        jdihDocument(3, 'Tiga'),
        jdihDocument(4, 'Empat', ['jenis' => 'KEPUTUSAN DPRD']),
        jdihDocument(5, 'Lima', ['jenis' => '../EVIL <b>JENIS</b>']),
    ]);

    expect(app(JdihApiService::class)->jenisOptions())->toBe([
        ['kode' => 'peraturan-walikota', 'nama' => 'Peraturan Walikota', 'jumlah' => 2],
        ['kode' => 'evil-jenis', 'nama' => '../Evil Jenis', 'jumlah' => 1],
        ['kode' => 'keputusan-dprd', 'nama' => 'Keputusan DPRD', 'jumlah' => 1],
        ['kode' => 'peraturan-daerah-kota', 'nama' => 'Peraturan Daerah Kota', 'jumlah' => 1],
    ]);
});

it('returns no document types, and does not retry for a minute, when JDIH is unreachable', function () {
    Log::spy();
    Http::fake(['jdih.test/*' => Http::response([], 503)]);
    $service = app(JdihApiService::class);

    expect($service->jenisOptions())->toBe([]);

    $sent = count(Http::recorded());
    expect($service->jenisOptions())->toBe([])
        ->and(count(Http::recorded()))->toBe($sent);
});

it('links "see all" to the JDIH listing, filtered by the original type name when it is known', function () {
    fakeJdihFeed([jdihDocument(1, 'Perwal')]);
    $service = app(JdihApiService::class);

    expect($service->listing()['index_url'])->toBe('https://jdih.test/dokumen/peraturan')
        ->and($service->listing('peraturan-walikota')['index_url'])->toBe('https://jdih.test/dokumen/index?DokumenSearch%5Bjenis_peraturan%5D=PERATURAN+WALIKOTA')
        ->and($service->listing('jenis-tidak-dikenal')['index_url'])->toBe('https://jdih.test/dokumen/peraturan')
        ->and($service->listing('../evil')['index_url'])->toBe('https://jdih.test/dokumen/peraturan');
});

it('refreshes the feed once and recomputes a combination without another request', function () {
    Http::fake(['jdih.test/*' => Http::sequence()
        ->push([jdihDocument(1, 'Perwal lama')])
        ->push([jdihDocument(1, 'Perwal lama'), jdihDocument(2, 'Perwal baru', ['tanggal_penetapan' => '2026-12-01'])])
        ->whenEmpty(Http::response([], 503)),
    ]);
    $service = app(JdihApiService::class);

    expect($service->latest())->toHaveCount(1);

    expect($service->refreshFeed())->toBe(2)
        ->and($service->latest())->toHaveCount(1);

    expect($service->refresh(null, null, 5))->toBe(2)
        ->and($service->latest()[0]->title)->toBe('Perwal baru');

    Http::assertSentCount(2);
});

it('keeps the cached feed when a refresh fails', function () {
    Http::fake(['jdih.test/*' => Http::sequence()
        ->push([jdihDocument(1, 'Perwal lama')])
        ->whenEmpty(Http::response([], 503)),
    ]);
    $service = app(JdihApiService::class);
    $service->latest();

    expect(fn () => $service->refreshFeed())->toThrow(Exception::class);

    expect($service->latest()[0]->title)->toBe('Perwal lama');
});
