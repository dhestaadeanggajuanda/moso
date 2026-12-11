<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kunjungan Inertia hanya mengganti isi halaman, bukan `<head>`. Padahal panel admin dan
 * halaman auth memuat `app.css`, sedangkan situs publik memuat CSS tema (yang bisa berbeda
 * per halaman). Berpindah di antara keduanya tanpa memuat ulang membuat halaman tampil tanpa
 * gaya tema: layout jalan tetapi warna, radius, dan tautan lewati-konten rusak. Contohnya
 * sesudah logout atau lewat logo di halaman login.
 *
 * Klien mengirim `X-Moso-Styles` (kelompok CSS halaman yang sedang tampil). Bila halaman
 * tujuan memakai kelompok lain, jawabannya diganti dengan pemuatan ulang penuh.
 */
class ReloadWhenStylesheetsDiffer
{
    public const HEADER = 'X-Moso-Styles';

    /**
     * Kelompok CSS sebuah halaman. Harus sama dengan `stylesheetGroup()` di resources/js/app.ts.
     */
    public static function group(string $component, mixed $theme): string
    {
        return str_starts_with($component, 'site/') ? 'site:'.(is_string($theme) ? $theme : '') : 'app';
    }

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $current = $request->header(self::HEADER);

        if ($current === null || ! $request->header('X-Inertia') || ! $response instanceof JsonResponse || $response->getStatusCode() !== 200) {
            return $response;
        }

        $content = (string) $response->getContent();

        // Komponen ada di awal JSON; tema (hanya untuk halaman situs) harus dibaca dari seluruh isi.
        if (preg_match('/^\{"component":"((?:[^"\\\\]|\\\\.)*)"/', $content, $match) !== 1) {
            return $response;
        }

        $component = stripslashes($match[1]);
        $target = str_starts_with($component, 'site/')
            ? self::group($component, json_decode($content, true)['props']['theme'] ?? null)
            : self::group($component, null);

        return $target === $current ? $response : Inertia::location($request->fullUrl());
    }
}
