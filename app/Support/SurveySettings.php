<?php

namespace App\Support;

use App\Enums\SurveyProvider;

/**
 * Pengaturan Survei Kepuasan Masyarakat, dibaca untuk halaman publik dan form Pengaturan.
 *
 * Nilai tersimpan diperiksa ulang tiap kali dibaca (bukan hanya saat disimpan): daftar
 * CSP_FRAME_SRC bisa berubah setelah disimpan, dan nilai yang rusak tidak boleh sampai
 * ke atribut `src` atau `href`.
 */
class SurveySettings
{
    /** Tautan survei lain: https absolut tanpa kredensial. */
    public const LINK_PATTERN = EmbedOrigins::PATTERN;

    public const LINK_MESSAGE = 'Alamat survei harus diawali "https://".';

    public function __construct(private Settings $settings) {}

    public function provider(): ?SurveyProvider
    {
        return SurveyProvider::current();
    }

    public function spbeUrl(): ?string
    {
        return $this->settings->get(SurveyProvider::SPBE_URL_KEY);
    }

    public function linkUrl(): ?string
    {
        return $this->settings->get(SurveyProvider::LINK_URL_KEY);
    }

    /**
     * Apa yang ditampilkan halaman /survei. `mode`: `embed` (formulir SPBE di jendela),
     * `link` (tombol ke situs lain), atau `closed` (belum dibuka atau pengaturannya tidak
     * dapat dipakai). Alamat hanya dikirim pada mode yang memakainya.
     *
     * @return array{mode: 'embed'|'link'|'closed', embed_url: string|null, link_url: string|null, host: string|null}
     */
    public function forPublic(): array
    {
        $provider = $this->provider();

        if ($provider === SurveyProvider::Spbe) {
            $url = SpbeSurveyUrl::canonical($this->spbeUrl());

            if ($url !== null && EmbedOrigins::isAllowed($url)) {
                return ['mode' => 'embed', 'embed_url' => $url, 'link_url' => null, 'host' => SpbeSurveyUrl::HOST];
            }
        }

        if ($provider === SurveyProvider::Link) {
            $url = trim((string) $this->linkUrl());

            if (preg_match(self::LINK_PATTERN, $url) === 1) {
                return ['mode' => 'link', 'embed_url' => null, 'link_url' => $url, 'host' => $this->hostOf($url)];
            }
        }

        return ['mode' => 'closed', 'embed_url' => null, 'link_url' => null, 'host' => null];
    }

    /**
     * Apakah host SPBE sudah diizinkan admin server (CSP_FRAME_SRC); tanpa itu
     * formulir diblokir peramban dan pengaturan SPBE tidak bisa disimpan.
     */
    public function spbeAllowed(): bool
    {
        return EmbedOrigins::isAllowed('https://'.SpbeSurveyUrl::HOST.'/');
    }

    private function hostOf(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : null;
    }
}
