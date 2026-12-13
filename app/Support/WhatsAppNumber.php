<?php

namespace App\Support;

/**
 * Nomor WhatsApp Indonesia dari isian pengelola ("0812-3456-7890", "+62 812 3456 7890").
 *
 * Satu-satunya tempat aturan normalisasi dan validasi nomor, dipakai SiteContext
 * (tautan wa.me untuk tema) dan validasi Pengaturan, sehingga nomor lama berformat
 * 08xx tetap bekerja tanpa migrasi dan tema tidak menghitung ulang sendiri.
 *
 * Nomor yang bukan seluler Indonesia (mis. telepon rumah 0562...) tidak punya
 * akun WhatsApp: normalize() mengembalikan null dan tema menampilkannya sebagai
 * teks biasa.
 */
final class WhatsAppNumber
{
    /**
     * Bentuk akhir: 62 + 8xx + 8 sampai 11 digit (total 11 sampai 14 digit), tanpa plus.
     */
    public const PATTERN = '/^628\d{8,11}$/';

    /**
     * Karakter yang wajar di isian nomor; selain ini (huruf, @, /) ditolak,
     * bukan dibuang diam-diam.
     */
    private const INPUT_PATTERN = '/^\+?[\d\s().-]+$/';

    /**
     * Nomor dalam format internasional tanpa plus ("6281234567890"), atau null
     * bila kosong atau bukan nomor seluler Indonesia yang masuk akal.
     */
    public static function normalize(?string $input): ?string
    {
        $input = trim((string) $input);

        if ($input === '' || preg_match(self::INPUT_PATTERN, $input) !== 1) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $input) ?? '';

        if (str_starts_with($digits, '62')) {
            // "+62 (0)812...": nol di depan kode negara tidak dipakai.
            $digits = '62'.ltrim(substr($digits, 2), '0');
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            // Ditulis tanpa awalan 0 ("812-3456-7890").
            $digits = '62'.$digits;
        } else {
            return null;
        }

        return preg_match(self::PATTERN, $digits) === 1 ? $digits : null;
    }

    public static function isValid(?string $input): bool
    {
        return self::normalize($input) !== null;
    }

    /**
     * Tautan obrolan; selalu https dan hanya memuat angka hasil normalize().
     */
    public static function url(string $normalized): string
    {
        return 'https://wa.me/'.$normalized;
    }

    /**
     * Data untuk tema, atau null bila nomor kosong atau tidak valid. `display`
     * adalah tulisan pengelola apa adanya (teks polos, dibatasi panjangnya).
     *
     * @return array{number: string, url: string, display: string}|null
     */
    public static function forSite(?string $input): ?array
    {
        $number = self::normalize($input);

        if ($number === null) {
            return null;
        }

        return [
            'number' => $number,
            'url' => self::url($number),
            'display' => trim((string) $input),
        ];
    }
}
