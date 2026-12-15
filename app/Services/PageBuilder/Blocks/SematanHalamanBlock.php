<?php

namespace App\Services\PageBuilder\Blocks;

use App\Support\EmbedOrigins;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Menampilkan halaman dari situs lain (mis. grafik atau dasbor) dalam bingkai.
 *
 * Skrip pihak ketiga tidak pernah berjalan di halaman ini: ia berjalan di dalam
 * bingkai bersandbox milik situs asalnya. Hanya host yang didaftarkan admin server
 * lewat CSP_FRAME_SRC yang diterima, divalidasi di sini dan diperiksa lagi saat
 * halaman dirender (daftar bisa berubah setelah blok disimpan).
 */
class SematanHalamanBlock extends AbstractBlock
{
    public const MIN_HEIGHT = 200;

    public const MAX_HEIGHT = 1600;

    public const DEFAULT_HEIGHT = 600;

    public function type(): string
    {
        return 'SematanHalaman';
    }

    public function label(): string
    {
        return 'Sematan Halaman';
    }

    public function description(): string
    {
        return 'Menampilkan halaman situs lain (mis. grafik atau dasbor) dalam bingkai. Hanya situs yang didaftarkan admin server.';
    }

    public function defaults(): array
    {
        return [
            'title' => '',
            'show_title' => true,
            'url' => '',
            'height' => self::DEFAULT_HEIGHT,
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120', 'required_with:url'],
            'show_title' => ['boolean'],
            'url' => [
                'nullable', 'string', 'max:500', 'regex:'.EmbedOrigins::PATTERN,
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && $value !== '' && ! EmbedOrigins::isAllowed($value)) {
                        $fail($this->notAllowedMessage());
                    }
                },
            ],
            'height' => ['required', 'integer', Rule::in(range(self::MIN_HEIGHT, self::MAX_HEIGHT))],
        ];
    }

    public function messages(): array
    {
        return [
            'url.regex' => EmbedOrigins::MESSAGE,
            'title.required_with' => 'Isi judul: dipakai sebagai nama bingkai untuk pembaca layar.',
            'height.in' => 'Tinggi bingkai '.self::MIN_HEIGHT.' sampai '.self::MAX_HEIGHT.' piksel.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'url' => 'alamat halaman',
            'height' => 'tinggi bingkai',
        ];
    }

    public function normalize(array $props): array
    {
        $props = parent::normalize($props);
        $height = is_numeric($props['height']) ? (int) $props['height'] : self::DEFAULT_HEIGHT;

        return [
            'title' => is_string($props['title']) ? trim($props['title']) : '',
            'show_title' => (bool) $props['show_title'],
            'url' => is_string($props['url']) ? trim($props['url']) : '',
            'height' => max(self::MIN_HEIGHT, min(self::MAX_HEIGHT, $height)),
        ];
    }

    /**
     * `embeddable` dihitung ulang tiap render: bila host dicabut dari daftar, tema
     * menampilkan tautan biasa, bukan bingkai kosong.
     */
    public function hydrate(array $props): ?array
    {
        $url = (string) ($props['url'] ?? '');

        if ($url === '' || EmbedOrigins::host($url) === null) {
            return null;
        }

        return [
            'embeddable' => EmbedOrigins::isAllowed($url),
            'host' => EmbedOrigins::host($url),
        ];
    }

    private function notAllowedMessage(): string
    {
        $allowed = EmbedOrigins::labels();

        return $allowed === []
            ? 'Belum ada situs yang diizinkan untuk disematkan. Minta admin server mendaftarkannya di CSP_FRAME_SRC.'
            : 'Situs ini belum diizinkan untuk disematkan. Yang diizinkan: '.implode(', ', $allowed).'. Minta admin server menambahkannya di CSP_FRAME_SRC.';
    }
}
