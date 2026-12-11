<?php

namespace App\Services\PageBuilder\Blocks;

use Illuminate\Validation\Rule;

/**
 * Deret angka penting (mis. jumlah layanan, tingkat kepuasan) yang diisi
 * pengelola secara manual. Sengaja tanpa penghitung otomatis: angka yang
 * dihitung dari data bisa menyesatkan bila datanya belum lengkap, sedangkan
 * angka manual punya penanggung jawab. `note` memuat periode atau sumber data.
 *
 * Nilai berupa teks bebas (mis. "12.480", "98%", "Rp 1,2 M"), bukan angka,
 * supaya format dan satuannya tetap dikendalikan pengelola.
 */
class AngkaKunciBlock extends AbstractBlock
{
    public const MAX_ITEMS = 6;

    public const ICONS = [
        'pengguna', 'layanan', 'dokumen', 'anggaran', 'wilayah', 'waktu', 'kepuasan', 'data',
    ];

    public function type(): string
    {
        return 'AngkaKunci';
    }

    public function label(): string
    {
        return 'Angka Kunci';
    }

    public function description(): string
    {
        return 'Deret angka penting yang diisi manual (mis. jumlah layanan, tingkat kepuasan), dengan catatan periode atau sumber.';
    }

    public function defaults(): array
    {
        return [
            'title' => 'Angka Kunci',
            'note' => null,
            'items' => [
                ['value' => '', 'label' => '', 'description' => null, 'icon' => 'data'],
            ],
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:140'],
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'items.*.value' => ['required', 'string', 'max:20'],
            'items.*.label' => ['required', 'string', 'max:60'],
            'items.*.description' => ['nullable', 'string', 'max:120'],
            'items.*.icon' => ['required', Rule::in(self::ICONS)],
        ];
    }

    public function messages(): array
    {
        return [
            'items.min' => 'Isi minimal satu angka.',
            'items.max' => 'Maksimal '.self::MAX_ITEMS.' angka.',
            'items.*.value.required' => 'Nilai angka :position belum diisi.',
            'items.*.label.required' => 'Label angka :position belum diisi.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul blok',
            'note' => 'catatan periode atau sumber',
            'items.*.value' => 'nilai',
            'items.*.label' => 'label',
            'items.*.description' => 'keterangan',
            'items.*.icon' => 'ikon',
        ];
    }

    public function normalize(array $props): array
    {
        $props = parent::normalize($props);
        $items = is_array($props['items']) ? array_slice($props['items'], 0, self::MAX_ITEMS) : [];

        return [
            'title' => $this->text($props['title']),
            'note' => $this->text($props['note']),
            'items' => array_values(array_map(fn (mixed $item): array => [
                'value' => $this->text(is_array($item) ? ($item['value'] ?? null) : null) ?? '',
                'label' => $this->text(is_array($item) ? ($item['label'] ?? null) : null) ?? '',
                'description' => $this->text(is_array($item) ? ($item['description'] ?? null) : null),
                'icon' => in_array(is_array($item) ? ($item['icon'] ?? null) : null, self::ICONS, true) ? (string) $item['icon'] : 'data',
            ], $items)),
        ];
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
