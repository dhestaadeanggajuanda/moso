<?php

use App\Support\WhatsAppNumber;

it('normalises Indonesian mobile numbers to the international form', function (?string $input, ?string $expected) {
    expect(WhatsAppNumber::normalize($input))->toBe($expected);
})->with([
    'awalan 0' => ['081234567890', '6281234567890'],
    'awalan 0 dengan tanda hubung' => ['0812-3456-7890', '6281234567890'],
    'awalan plus 62' => ['+6281234567890', '6281234567890'],
    'awalan plus 62 dengan spasi' => ['+62 812 3456 7890', '6281234567890'],
    'awalan 62' => ['6281234567890', '6281234567890'],
    'awalan 62 tanpa plus dengan spasi' => ['62 812-3456-7890', '6281234567890'],
    'nol di dalam kode negara' => ['+62 (0)812 3456 7890', '6281234567890'],
    'tanpa awalan 0' => ['812-3456-7890', '6281234567890'],
    'kurung dan titik' => ['(0812) 3456.7890', '6281234567890'],
    'dengan spasi di tepi' => ["  081234567890\n", '6281234567890'],
    'nomor 11 digit' => ['08123456789', '628123456789'],
    'nomor 14 digit' => ['+62812345678901', '62812345678901'],
]);

it('rejects input that is not a mobile WhatsApp number', function (?string $input) {
    expect(WhatsAppNumber::normalize($input))->toBeNull()
        ->and(WhatsAppNumber::isValid($input))->toBeFalse()
        ->and(WhatsAppNumber::forSite($input))->toBeNull();
})->with([
    'null' => [null],
    'kosong' => [''],
    'spasi saja' => ['   '],
    'telepon rumah Singkawang' => ['(0562) 631234'],
    'telepon rumah tanpa tanda' => ['0562631234'],
    'terlalu pendek' => ['0812345'],
    'terlalu panjang' => ['0812345678901234'],
    'huruf' => ['0812-ABCD-7890'],
    'tautan' => ['https://wa.me/6281234567890'],
    'dua nomor' => ['081234567890 / 081298765432'],
    'kode negara lain' => ['+60 12 345 6789'],
    'plus di tengah' => ['0812+3456+7890'],
    'markup' => ['<b>081234567890</b>'],
]);

it('builds an https wa.me link from digits only', function () {
    $site = WhatsAppNumber::forSite(' 0812-3456-7890 ');

    expect($site)->toBe([
        'number' => '6281234567890',
        'url' => 'https://wa.me/6281234567890',
        'display' => '0812-3456-7890',
    ])->and($site['url'])->toMatch('#^https://wa\.me/\d+$#');
});
