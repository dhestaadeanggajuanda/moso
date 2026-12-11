<?php

namespace App\Services\PageBuilder\Blocks;

use App\Support\SafeUrl;
use Illuminate\Validation\Rule;

/**
 * Deret tautan ke situs terkait (SP4N-LAPOR!, JDIH, Satu Data, dan sejenisnya)
 * berupa kartu bertulisan dengan ikon bawaan. Tidak memakai logo pihak ketiga:
 * hak pakai dan ukuran logo belum diputuskan. Semua alamat wajib lolos SafeUrl.
 */
class TautanTerkaitBlock extends AbstractBlock
{
    public const MAX_ITEMS = 12;

    /**
     * Ikon yang boleh dipilih; tema memetakan nama ini ke ikon Lucide.
     */
    public const ICONS = [
        'situs', 'pengaduan', 'hukum', 'data', 'dokumen', 'layanan', 'kontak', 'berita',
    ];

    public function type(): string
    {
        return 'TautanTerkait';
    }

    public function label(): string
    {
        return 'Tautan Terkait';
    }

    public function description(): string
    {
        return 'Kartu tautan ke situs terkait (mis. SP4N-LAPOR!, JDIH, Satu Data), berikon dengan keterangan singkat.';
    }

    public function defaults(): array
    {
        return [
            'title' => 'Tautan Terkait',
            'items' => [
                [
                    'label' => 'SP4N-LAPOR!',
                    'url' => 'https://www.lapor.go.id',
                    'description' => 'Layanan aspirasi dan pengaduan online rakyat.',
                    'icon' => 'pengaduan',
                ],
            ],
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'items.*.label' => ['required', 'string', 'max:60'],
            'items.*.url' => ['required', 'string', 'max:500', 'regex:'.SafeUrl::PATTERN],
            'items.*.description' => ['nullable', 'string', 'max:140'],
            'items.*.icon' => ['required', Rule::in(self::ICONS)],
        ];
    }

    public function messages(): array
    {
        return [
            'items.*.url.regex' => SafeUrl::MESSAGE,
            'items.min' => 'Isi minimal satu tautan.',
            'items.max' => 'Maksimal '.self::MAX_ITEMS.' tautan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul blok',
            'items.*.label' => 'nama tautan',
            'items.*.url' => 'alamat tautan',
            'items.*.description' => 'keterangan tautan',
            'items.*.icon' => 'ikon',
        ];
    }

    public function normalize(array $props): array
    {
        $props = parent::normalize($props);
        $items = is_array($props['items']) ? array_slice($props['items'], 0, self::MAX_ITEMS) : [];

        return [
            'title' => filled($props['title']) ? (string) $props['title'] : null,
            'items' => array_values(array_map(fn (mixed $item): array => [
                'label' => $this->text($item, 'label') ?? '',
                'url' => $this->text($item, 'url') ?? '',
                'description' => $this->text($item, 'description'),
                'icon' => in_array($this->text($item, 'icon'), self::ICONS, true) ? (string) $this->text($item, 'icon') : 'situs',
            ], $items)),
        ];
    }

    private function text(mixed $item, string $key): ?string
    {
        $value = is_array($item) ? ($item[$key] ?? null) : null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
