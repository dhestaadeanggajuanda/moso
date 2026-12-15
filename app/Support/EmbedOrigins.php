<?php

namespace App\Support;

/**
 * Daftar situs yang boleh dimuat dalam bingkai (blok Sematan Halaman).
 *
 * Sumbernya satu: CSP_FRAME_SRC per instance (config `security.csp.frame_src`),
 * yang juga menjadi `frame-src` di header CSP. Dengan begitu yang lolos validasi
 * di Builder pasti juga dimuat peramban, dan sebaliknya tidak ada host yang bisa
 * disematkan tanpa persetujuan admin server. Pencocokan meniru semantik CSP:
 * skema https, host persis atau `*.domain` (hanya subdomain), port bawaan 443
 * kecuali ditulis. Entri hanya-skema (`https:`) atau `*` sengaja tidak dihitung:
 * itu membuka semua situs.
 */
final class EmbedOrigins
{
    /**
     * Alamat sematan yang sah: https absolut, tanpa kredensial, bukan host aplikasi
     * sendiri (bingkai satu origin dengan `allow-same-origin` bisa lolos sandbox).
     */
    public const PATTERN = '#^https://[^\s\\\\/@?\#]+(?::\d{1,5})?(?:[/?\#][^\s\\\\]*)?$#i';

    public const MESSAGE = 'Alamat sematan harus diawali "https://".';

    public static function isAllowed(?string $url): bool
    {
        $parts = self::parse($url);

        if ($parts === null) {
            return false;
        }

        foreach (self::entries() as $entry) {
            if ($entry['port'] !== '*' && $entry['port'] !== $parts['port']) {
                continue;
            }

            if ($entry['wildcard']
                ? str_ends_with($parts['host'], '.'.$entry['host']) && strlen($parts['host']) > strlen($entry['host']) + 1
                : $parts['host'] === $entry['host']) {
                return true;
            }
        }

        return false;
    }

    public static function host(?string $url): ?string
    {
        return self::parse($url)['host'] ?? null;
    }

    /**
     * Origin yang bisa dipilih editor, untuk ditampilkan di inspector (tanpa jalur).
     *
     * @return list<string>
     */
    public static function labels(): array
    {
        return array_map(
            fn (array $entry): string => ($entry['wildcard'] ? '*.' : '').$entry['host'].($entry['port'] === '443' ? '' : ':'.$entry['port']),
            self::entries(),
        );
    }

    /**
     * @return array{host: string, port: string}|null
     */
    private static function parse(?string $url): ?array
    {
        if ($url === null || preg_match(self::PATTERN, $url) !== 1) {
            return null;
        }

        $parts = parse_url($url);
        $host = is_array($parts) && isset($parts['host']) ? strtolower(rtrim($parts['host'], '.')) : '';

        if ($host === '' || $host === self::appHost()) {
            return null;
        }

        return ['host' => $host, 'port' => (string) ($parts['port'] ?? 443)];
    }

    /**
     * @return list<array{host: string, port: string, wildcard: bool}>
     */
    private static function entries(): array
    {
        $entries = [];

        foreach ((array) config('security.csp.frame_src', []) as $source) {
            $source = strtolower(trim((string) $source));

            if (! preg_match('#^(?:https://)?(\*\.)?([a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*)(?::(\d{1,5}|\*))?/?$#', $source, $match)) {
                continue;
            }

            $entries[] = ['host' => $match[2], 'port' => ($match[6] ?? '') !== '' ? $match[6] : '443', 'wildcard' => $match[1] === '*.'];
        }

        return $entries;
    }

    private static function appHost(): ?string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : null;
    }
}
