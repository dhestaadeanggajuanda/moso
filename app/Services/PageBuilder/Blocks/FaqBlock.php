<?php

namespace App\Services\PageBuilder\Blocks;

/**
 * Daftar pertanyaan yang sering diajukan. Jawaban berupa teks polos (baris
 * kosong memisahkan paragraf); tema menampilkannya dengan {{ }}, tidak pernah
 * v-html, sehingga tidak ada HTML dari pengelola yang perlu disanitasi.
 */
class FaqBlock extends AbstractBlock
{
    public const MAX_ITEMS = 20;

    public function type(): string
    {
        return 'Faq';
    }

    public function label(): string
    {
        return 'FAQ';
    }

    public function description(): string
    {
        return 'Daftar pertanyaan yang sering diajukan, tiap pertanyaan membuka jawabannya.';
    }

    /**
     * Satu butir kosong sebagai awal: halaman tidak bisa disimpan sebelum
     * diisi, jadi tidak ada teks contoh yang terbit tanpa sengaja.
     */
    public function defaults(): array
    {
        return [
            'title' => 'Pertanyaan yang Sering Diajukan',
            'items' => [
                ['question' => '', 'answer' => ''],
            ],
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'items.*.question' => ['required', 'string', 'max:200'],
            'items.*.answer' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.min' => 'Isi minimal satu pertanyaan.',
            'items.max' => 'Maksimal '.self::MAX_ITEMS.' pertanyaan.',
            'items.*.question.required' => 'Pertanyaan :position belum diisi.',
            'items.*.answer.required' => 'Jawaban :position belum diisi.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul blok',
            'items.*.question' => 'pertanyaan',
            'items.*.answer' => 'jawaban',
        ];
    }

    /**
     * Hanya pertanyaan dan jawaban yang disimpan untuk setiap butir.
     */
    public function normalize(array $props): array
    {
        $props = parent::normalize($props);
        $items = is_array($props['items']) ? $props['items'] : [];

        return [
            'title' => filled($props['title']) ? (string) $props['title'] : null,
            'items' => array_values(array_map(fn (mixed $item): array => [
                'question' => (string) (is_array($item) ? ($item['question'] ?? '') : ''),
                'answer' => (string) (is_array($item) ? ($item['answer'] ?? '') : ''),
            ], array_slice($items, 0, self::MAX_ITEMS))),
        ];
    }
}
