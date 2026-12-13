<?php

use App\Support\Settings;
use App\Support\SiteContext;
use Illuminate\Http\Request;

function siteContext(): array
{
    return app(SiteContext::class)->toArray(Request::create('/'));
}

it('only passes links with a safe scheme from the settings to the theme', function (string $value, ?string $expected) {
    $settings = app(Settings::class);
    $settings->put('contact.complaint_url', $value);
    $settings->put('social.facebook', $value);

    $site = siteContext();

    expect($site['contact']['complaint_url'])->toBe($expected)
        ->and($site['social']['facebook'] ?? null)->toBe($expected);
})->with([
    'https' => ['https://www.lapor.go.id', 'https://www.lapor.go.id'],
    'javascript' => ['javascript:alert(1)', null],
    'protocol relative' => ['//evil.test', null],
    'backslash protocol relative' => ['/\evil.test', null],
    'internal path' => ['/pengaduan', '/pengaduan'],
]);

it('resolves logo paths on the public disk and ignores anything else', function () {
    config(['filesystems.disks.s3.url' => 'https://media.example.go.id/moso-public']);
    $settings = app(Settings::class);
    $settings->put('site.logo_pemkot', 'branding/logo-pemkot.webp');
    $settings->put('site.logo_dinas', '../.env');

    $site = siteContext();

    expect($site['logos']['pemkot'])->toBe('https://media.example.go.id/moso-public/branding/logo-pemkot.webp')
        ->and($site['logos']['dinas'])->toBeNull();
});

it('passes the running moso version to the theme', function () {
    $packageVersion = json_decode((string) file_get_contents(base_path('package.json')), true)['version'];

    expect(siteContext()['version'])->toBe($packageVersion)
        ->and($packageVersion)->toMatch('/^\d+\.\d+\.\d+/');
});

it('derives the WhatsApp link from the legacy contact.phone setting', function (?string $phone, ?array $expected) {
    $settings = app(Settings::class);
    $settings->put('contact.phone', $phone);

    $site = siteContext();

    expect($site['contact']['whatsapp'])->toBe($expected)
        ->and($site['contact']['phone'])->toBe($phone);
})->with([
    'nomor lama 08xx' => ['081234567890', ['number' => '6281234567890', 'url' => 'https://wa.me/6281234567890', 'display' => '081234567890']],
    'format internasional' => ['+62 812 3456 7890', ['number' => '6281234567890', 'url' => 'https://wa.me/6281234567890', 'display' => '+62 812 3456 7890']],
    'telepon rumah tetap sebagai teks' => ['(0562) 631234', null],
    'kosong' => ['', null],
    'belum diatur' => [null, null],
]);
