<?php

use App\Support\EmbedOrigins;

beforeEach(function () {
    config([
        'app.url' => 'https://dev-dukcapil.singkawangkota.go.id',
        'security.csp.frame_src' => ['https://sibale.singkawangkota.go.id', 'https://*.grafik.example.go.id', 'https://data.example.go.id:8443'],
    ]);
});

it('allows only hosts registered in CSP_FRAME_SRC', function (string $url, bool $allowed) {
    expect(EmbedOrigins::isAllowed($url))->toBe($allowed);
})->with([
    'host terdaftar' => ['https://sibale.singkawangkota.go.id/grafik', true],
    'host terdaftar dengan query' => ['https://sibale.singkawangkota.go.id/grafik.html?tahun=2026#atas', true],
    'huruf besar' => ['https://SIBALE.Singkawangkota.go.id/grafik', true],
    'titik di ujung host' => ['https://sibale.singkawangkota.go.id./grafik', true],
    'subdomain wildcard' => ['https://a.grafik.example.go.id/x', true],
    'subdomain bertingkat wildcard' => ['https://a.b.grafik.example.go.id/x', true],
    'domain induk wildcard tidak ikut' => ['https://grafik.example.go.id/x', false],
    'akhiran mirip' => ['https://evilgrafik.example.go.id/x', false],
    'port tertulis di daftar' => ['https://data.example.go.id:8443/x', true],
    'port lain dari daftar' => ['https://data.example.go.id/x', false],
    'port lain tanpa tertulis' => ['https://sibale.singkawangkota.go.id:8443/x', false],
    'port bawaan eksplisit' => ['https://sibale.singkawangkota.go.id:443/x', true],
    'host lain' => ['https://evil.example/x', false],
    'subdomain dari host biasa' => ['https://x.sibale.singkawangkota.go.id/x', false],
    'host terdaftar sebagai subdomain palsu' => ['https://sibale.singkawangkota.go.id.evil.example/x', false],
    'kredensial menyamar' => ['https://sibale.singkawangkota.go.id@evil.example/x', false],
    'kredensial di depan host sah' => ['https://evil.example@sibale.singkawangkota.go.id/x', false],
    'http biasa' => ['http://sibale.singkawangkota.go.id/x', false],
    'protocol relative' => ['//sibale.singkawangkota.go.id/x', false],
    'javascript' => ['javascript:alert(1)', false],
    'data' => ['data:text/html,<script>alert(1)</script>', false],
    'backslash' => ['https://sibale.singkawangkota.go.id\\@evil.example/x', false],
    'spasi' => ['https://sibale.singkawangkota.go.id /x', false],
    'path internal' => ['/grafik', false],
    'kosong' => ['', false],
]);

it('never allows the application host itself, even if someone registers it', function () {
    config(['security.csp.frame_src' => ['https://dev-dukcapil.singkawangkota.go.id']]);

    expect(EmbedOrigins::isAllowed('https://dev-dukcapil.singkawangkota.go.id/admin'))->toBeFalse();
});

it('ignores entries that would open every site', function (string $entry) {
    config(['security.csp.frame_src' => [$entry]]);

    expect(EmbedOrigins::isAllowed('https://evil.example/x'))->toBeFalse()
        ->and(EmbedOrigins::labels())->toBe([]);
})->with(['https:', '*', 'https://*', "'self'", 'data:', 'http://sibale.singkawangkota.go.id']);

it('allows nothing when the list is empty', function () {
    config(['security.csp.frame_src' => []]);

    expect(EmbedOrigins::isAllowed('https://sibale.singkawangkota.go.id/x'))->toBeFalse();
});

it('lists the registered sites for the editor', function () {
    expect(EmbedOrigins::labels())->toBe(['sibale.singkawangkota.go.id', '*.grafik.example.go.id', 'data.example.go.id:8443']);
});
