<?php

use App\Enums\SurveyQuality;

// Batas rentang Tabel II Permenpan RB No. 14 Tahun 2017 (Berita Negara 708/2017).
it('maps the converted IKM to the service quality of the regulation', function (float $ikm, SurveyQuality $expected) {
    expect(SurveyQuality::fromIkm($ikm))->toBe($expected);
})->with([
    'tertinggi' => [100.00, SurveyQuality::A],
    'batas bawah A' => [88.31, SurveyQuality::A],
    'tepat di bawah A' => [88.30, SurveyQuality::B],
    'batas bawah B' => [76.61, SurveyQuality::B],
    'tepat di bawah B' => [76.60, SurveyQuality::C],
    'batas bawah C' => [65.00, SurveyQuality::C],
    'tepat di bawah C' => [64.99, SurveyQuality::D],
    'batas bawah D' => [25.00, SurveyQuality::D],
    'di bawah skala resmi tetap D' => [0.0, SurveyQuality::D],
    'pembulatan ke dua desimal tidak jatuh di celah' => [88.305, SurveyQuality::A],
    'pembulatan ke bawah' => [88.304, SurveyQuality::B],
]);

it('labels every quality in Indonesian', function () {
    expect(array_map(fn (SurveyQuality $quality) => $quality->label(), SurveyQuality::cases()))
        ->toBe(['Sangat Baik', 'Baik', 'Kurang Baik', 'Tidak Baik']);
});
