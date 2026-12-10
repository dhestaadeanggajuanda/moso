<?php

namespace App\Services\Content;

use Illuminate\Support\Str;

/**
 * Mengubah teks dari sumber luar (HTML atau markdown) menjadi teks polos.
 *
 * Hasilnya aman dirender dengan interpolasi biasa di frontend dan tidak pernah
 * butuh v-html (OWASP A03).
 */
final class PlainText
{
    public static function fromHtml(mixed $html): ?string
    {
        if (! is_string($html)) {
            return null;
        }

        $text = Str::squish(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $text === '' ? null : $text;
    }

    /**
     * Teks markdown (mis. deskripsi dataset CKAN) tanpa penanda markdown, HTML, dan URL tautan.
     */
    public static function fromMarkdown(mixed $markdown): ?string
    {
        if (! is_string($markdown)) {
            return null;
        }

        $text = strip_tags($markdown);
        // Gambar dan tautan [teks](url): hanya teksnya yang dipertahankan.
        $text = (string) preg_replace('/!?\[([^\]]*)\]\([^)]*\)/u', '$1', $text);
        // Blok kode, kode sebaris, penegasan, judul, kutipan, dan penanda daftar.
        $text = (string) preg_replace('/```[^\n]*\n?/u', ' ', $text);
        $text = (string) preg_replace('/^\s{0,3}(?:#{1,6}|>|[-*+]|\d+\.)\s+/mu', '', $text);
        $text = (string) preg_replace('/[*_`~]{1,3}/u', '', $text);

        return self::fromHtml($text);
    }
}
