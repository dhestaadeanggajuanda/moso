<?php

namespace App\Support;

/**
 * Alamat embed formulir SPBE Survei Digital.
 *
 * Bentuknya `https://surveidigital.spbe.go.id/embed/survey/<kode>/embed/view/?jenis_layanan=<nama>`.
 * Nama layanan sering berisi spasi (yang ditolak SafeUrl), jadi alamat dibaca per bagian lalu
 * dirakit ulang: host dan jalur tetap, kode hanya karakter aman, dan tiap nilai kueri di-encode.
 * Yang tersimpan dan dikirim ke peramban selalu hasil rakitan ini, bukan masukan mentah.
 *
 * Kode embed terikat pada domain yang didaftarkan di SPBE: kode milik situs lain tidak
 * berfungsi di sini, dan aplikasi tidak dapat memeriksanya.
 */
final class SpbeSurveyUrl
{
    public const HOST = 'surveidigital.spbe.go.id';

    public const MESSAGE = 'Alamat embed SPBE harus berbentuk https://surveidigital.spbe.go.id/embed/survey/<kode>/embed/view/?jenis_layanan=<nama layanan>.';

    private const MAX_LENGTH = 500;

    private const MAX_PARAMETERS = 5;

    private const MAX_VALUE_LENGTH = 200;

    /** Hanya host dan jalur; kueri dibaca terpisah karena boleh memuat spasi. */
    private const PATTERN = '#^https://surveidigital\.spbe\.go\.id/embed/survey/([A-Za-z0-9._~+=-]{6,512})/embed/view(/?)(?:\?(.*))?$#s';

    /**
     * Alamat kanonik, atau null bila bukan alamat embed SPBE yang sah.
     */
    public static function canonical(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '' || strlen($url) > self::MAX_LENGTH || preg_match('/[\x00-\x1F\x7F\\\\]/', $url) === 1) {
            return null;
        }

        if (preg_match(self::PATTERN, $url, $match) !== 1) {
            return null;
        }

        $query = self::canonicalQuery($match[3] ?? '');

        if ($query === null) {
            return null;
        }

        return 'https://'.self::HOST.'/embed/survey/'.$match[1].'/embed/view'.$match[2].($query === '' ? '' : '?'.$query);
    }

    private static function canonicalQuery(string $query): ?string
    {
        // Fragmen tidak ikut dikirim ke server dan tidak pernah dibutuhkan formulir.
        if ($query === '') {
            return '';
        }

        if (str_contains($query, '#')) {
            return null;
        }

        $pairs = [];

        foreach (explode('&', $query) as $part) {
            if ($part === '') {
                continue;
            }

            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $value = rawurldecode($value);

            if (preg_match('/^[a-z][a-z0-9_]{0,39}$/', $key) !== 1
                || isset($pairs[$key])
                || ! mb_check_encoding($value, 'UTF-8')
                || preg_match('/\p{C}/u', $value) === 1
                || mb_strlen($value) > self::MAX_VALUE_LENGTH) {
                return null;
            }

            // Parameter tanpa nilai tidak berarti apa pun bagi formulir.
            if ($value !== '') {
                $pairs[$key] = $value;
            }
        }

        if (count($pairs) > self::MAX_PARAMETERS) {
            return null;
        }

        return implode('&', array_map(
            fn (string $key, string $value): string => $key.'='.rawurlencode($value),
            array_keys($pairs),
            $pairs,
        ));
    }
}
