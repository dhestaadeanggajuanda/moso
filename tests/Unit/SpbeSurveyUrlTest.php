<?php

use App\Support\SpbeSurveyUrl;

// Kode di bawah sintetis; kode embed SPBE yang asli tidak disimpan di repo.
const TOKEN_UJI = 'KodeSintetisUji_123-abc';

function spbe(string $suffix): string
{
    return 'https://surveidigital.spbe.go.id/embed/survey/'.TOKEN_UJI.'/embed/view'.$suffix;
}

it('rebuilds the embed address, encoding spaces in the service name', function (string $input, string $expected) {
    expect(SpbeSurveyUrl::canonical($input))->toBe($expected);
})->with([
    'spasi pada nama layanan' => [spbe('/?jenis_layanan=JDIH DPRD KOTA SINGKAWANG'), spbe('/?jenis_layanan=JDIH%20DPRD%20KOTA%20SINGKAWANG')],
    'sudah ter-encode' => [spbe('/?jenis_layanan=JDIH%20DPRD'), spbe('/?jenis_layanan=JDIH%20DPRD')],
    'tanda plus tidak diubah menjadi spasi' => [spbe('/?jenis_layanan=A+B'), spbe('/?jenis_layanan=A%2BB')],
    'tanpa kueri' => [spbe('/'), spbe('/')],
    'tanpa garis miring akhir' => [spbe('?jenis_layanan=Layanan KTP'), spbe('?jenis_layanan=Layanan%20KTP')],
    'spasi di tepi dibuang' => ['  '.spbe('/?jenis_layanan=X').'  ', spbe('/?jenis_layanan=X')],
    'parameter tanpa nilai dibuang' => [spbe('/?jenis_layanan=&lang=id'), spbe('/?lang=id')],
    'huruf bukan ASCII' => [spbe('/?jenis_layanan=Layanan Kependudukan é'), spbe('/?jenis_layanan=Layanan%20Kependudukan%20%C3%A9')],
    'penyerang tidak bisa menyisipkan parameter lewat nilai' => [spbe('/?jenis_layanan=a%26x%3D1'), spbe('/?jenis_layanan=a%26x%3D1')],
]);

it('rejects anything that is not the SPBE embed address', function (?string $input) {
    expect(SpbeSurveyUrl::canonical($input))->toBeNull();
})->with([
    'kosong' => [''],
    'null' => [null],
    'http' => ['http://surveidigital.spbe.go.id/embed/survey/'.TOKEN_UJI.'/embed/view/'],
    'host lain' => ['https://survei.contoh.go.id/embed/survey/'.TOKEN_UJI.'/embed/view/'],
    'host dengan akhiran penyerang' => ['https://surveidigital.spbe.go.id.contoh.id/embed/survey/'.TOKEN_UJI.'/embed/view/'],
    'host di dalam jalur' => ['https://contoh.id/https://surveidigital.spbe.go.id/embed/survey/'.TOKEN_UJI.'/embed/view/'],
    'subdomain' => ['https://www.surveidigital.spbe.go.id/embed/survey/'.TOKEN_UJI.'/embed/view/'],
    'kredensial' => ['https://pengguna@surveidigital.spbe.go.id/embed/survey/'.TOKEN_UJI.'/embed/view/'],
    'kredensial berkedok host' => ['https://surveidigital.spbe.go.id@contoh.id/embed/survey/'.TOKEN_UJI.'/embed/view/'],
    'port' => ['https://surveidigital.spbe.go.id:8443/embed/survey/'.TOKEN_UJI.'/embed/view/'],
    'jalur lain' => ['https://surveidigital.spbe.go.id/admin/survey/'.TOKEN_UJI.'/embed/view/'],
    'jalur tambahan' => ['https://surveidigital.spbe.go.id/embed/survey/'.TOKEN_UJI.'/embed/view/../../admin'],
    'kode terlalu pendek' => ['https://surveidigital.spbe.go.id/embed/survey/abc/embed/view/'],
    'kode memuat garis miring' => ['https://surveidigital.spbe.go.id/embed/survey/'.TOKEN_UJI.'/lain/embed/view/'],
    'fragmen' => [spbe('/?jenis_layanan=X#bagian')],
    'garis miring terbalik' => [spbe('/?jenis_layanan=a\\b')],
    'baris baru' => [spbe("/?jenis_layanan=a\nb")],
    'karakter kontrol ter-encode' => [spbe('/?jenis_layanan=a%00b')],
    'UTF-8 rusak' => [spbe('/?jenis_layanan=%FF%FE')],
    'nama parameter huruf besar' => [spbe('/?JENIS=X')],
    'nama parameter aneh' => [spbe('/?a[]=X')],
    'parameter ganda' => [spbe('/?jenis_layanan=A&jenis_layanan=B')],
    'terlalu banyak parameter' => [spbe('/?a=1&b=2&c=3&d=4&e=5&f=6')],
    'nilai terlalu panjang' => [spbe('/?jenis_layanan='.str_repeat('a', 201))],
    'alamat terlalu panjang' => [spbe('/?jenis_layanan='.str_repeat('a', 480))],
    'skema javascript' => ['javascript:alert(1)'],
]);

it('is idempotent', function () {
    $once = SpbeSurveyUrl::canonical(spbe('/?jenis_layanan=Layanan Satu %26 Dua'));

    expect($once)->not->toBeNull()
        ->and(SpbeSurveyUrl::canonical($once))->toBe($once);
});
