<?php

namespace App\Support;

/**
 * Versi moso yang sedang berjalan, dibaca dari package.json (satu-satunya tempat nomor
 * versi dinaikkan saat rilis; berkasnya ikut masuk ke image produksi).
 */
final class AppVersion
{
    private const PATTERN = '/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/';

    private static ?string $cached = null;

    /**
     * Nomor versi tanpa awalan "v" (mis. "3.18.1"), atau null bila tidak terbaca.
     */
    public static function current(): ?string
    {
        if (self::$cached === null) {
            $path = base_path('package.json');
            $json = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
            $version = is_array($json) && is_string($json['version'] ?? null) ? $json['version'] : '';

            self::$cached = preg_match(self::PATTERN, $version) === 1 ? $version : '';
        }

        return self::$cached !== '' ? self::$cached : null;
    }
}
