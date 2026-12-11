<?php

namespace App\Services\PageBuilder\Blocks;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Galeri foto dari unggahan atau Pustaka Media. Setiap foto wajib punya teks
 * alternatif (WCAG 1.1.1); keterangan opsional. Foto disimpan sebagai path
 * (pola folder Pustaka Media), URL-nya dirakit saat render. Tanpa lightbox:
 * foto ditampilkan apa adanya supaya halaman tetap ringan.
 */
class GaleriFotoBlock extends AbstractBlock
{
    public const MAX_ITEMS = 12;

    public function type(): string
    {
        return 'GaleriFoto';
    }

    public function label(): string
    {
        return 'Galeri Foto';
    }

    public function description(): string
    {
        return 'Kumpulan foto (maksimal 12) dari unggahan atau Pustaka Media, dengan teks alternatif dan keterangan.';
    }

    /**
     * Satu butir kosong sebagai awal: halaman tidak bisa disimpan sebelum
     * fotonya dipilih dan teks alternatifnya diisi.
     */
    public function defaults(): array
    {
        return [
            'title' => 'Galeri Foto',
            'columns' => 3,
            'items' => [$this->emptyItem()],
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'columns' => ['required', 'integer', Rule::in([2, 3, 4])],
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'items.*.image_path' => ['required', 'string', 'regex:'.HeroBannerBlock::IMAGE_PATH_PATTERN],
            'items.*.image_alt' => ['required', 'string', 'max:160'],
            'items.*.caption' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.min' => 'Isi minimal satu foto.',
            'items.max' => 'Maksimal '.self::MAX_ITEMS.' foto.',
            'items.*.image_path.required' => 'Foto :position belum dipilih.',
            'items.*.image_path.regex' => 'Foto :position tidak valid. Pilih atau unggah ulang fotonya.',
            'items.*.image_alt.required' => 'Teks alternatif foto :position wajib diisi supaya foto bisa dibaca pembaca layar.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul blok',
            'columns' => 'jumlah kolom',
            'items.*.image_alt' => 'teks alternatif foto',
            'items.*.caption' => 'keterangan foto',
        ];
    }

    public function normalize(array $props): array
    {
        $props = parent::normalize($props);
        $items = is_array($props['items']) ? array_slice($props['items'], 0, self::MAX_ITEMS) : [];

        return [
            'title' => filled($props['title']) ? (string) $props['title'] : null,
            'columns' => in_array((int) $props['columns'], [2, 3, 4], true) ? (int) $props['columns'] : 3,
            'items' => array_values(array_map(fn (mixed $item): array => [
                'image_path' => $this->text($item, 'image_path') ?? '',
                'image_alt' => $this->text($item, 'image_alt') ?? '',
                'caption' => $this->text($item, 'caption'),
            ], $items)),
        ];
    }

    /**
     * URL foto per butir (urutan sama dengan props.items); path yang tidak
     * lolos pola menjadi null dan dilewati tema.
     *
     * @return array{images: list<string|null>}
     */
    public function hydrate(array $props): ?array
    {
        return [
            'images' => array_values(array_map(
                fn (array $item): ?string => preg_match(HeroBannerBlock::IMAGE_PATH_PATTERN, $item['image_path']) === 1
                    ? Storage::disk('s3')->url($item['image_path'])
                    : null,
                $this->normalize($props)['items'],
            )),
        ];
    }

    /**
     * @return array{image_path: null, image_alt: null, caption: null}
     */
    private function emptyItem(): array
    {
        return ['image_path' => null, 'image_alt' => null, 'caption' => null];
    }

    private function text(mixed $item, string $key): ?string
    {
        $value = is_array($item) ? ($item[$key] ?? null) : null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
