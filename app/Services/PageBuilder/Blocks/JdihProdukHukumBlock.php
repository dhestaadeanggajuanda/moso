<?php

namespace App\Services\PageBuilder\Blocks;

use App\Services\Jdih\JdihApiService;
use App\Services\Jdih\LegalDocumentItem;
use Illuminate\Validation\Rule;

/**
 * Produk hukum terbaru dari JDIH DPRD, opsional per jenis peraturan dan status.
 *
 * Contoh props tersimpan:
 * {"title": "Produk Hukum Terbaru", "limit": 5, "jenis": "peraturan-walikota", "status": "berlaku"}
 */
class JdihProdukHukumBlock extends AbstractBlock
{
    public function __construct(private JdihApiService $jdih) {}

    public function type(): string
    {
        return 'JdihProdukHukum';
    }

    public function label(): string
    {
        return 'Produk Hukum JDIH';
    }

    public function description(): string
    {
        return 'Peraturan terbaru dari JDIH DPRD Kota Singkawang, bisa disaring per jenis dan status.';
    }

    public function defaults(): array
    {
        return [
            'title' => 'Produk Hukum Terbaru',
            'limit' => 5,
            'jenis' => null,
            'status' => 'berlaku',
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'limit' => ['required', 'integer', 'between:1,10'],
            'jenis' => ['nullable', 'string', 'regex:'.JdihApiService::JENIS_PATTERN],
            'status' => ['nullable', 'string', Rule::in(JdihApiService::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.regex' => 'Jenis peraturan hanya boleh huruf kecil, angka, dan tanda hubung (maks. 80 karakter).',
            'status.in' => 'Status harus "berlaku" atau "dicabut".',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul blok',
            'limit' => 'jumlah produk hukum',
            'jenis' => 'jenis peraturan',
            'status' => 'status',
        ];
    }

    public function normalize(array $props): array
    {
        $props = parent::normalize($props);

        return [
            'title' => filled($props['title']) ? (string) $props['title'] : null,
            'limit' => (int) $props['limit'],
            'jenis' => filled($props['jenis']) ? (string) $props['jenis'] : null,
            'status' => filled($props['status']) ? (string) $props['status'] : null,
        ];
    }

    public function hydrate(array $props): ?array
    {
        $props = $this->normalize($props);

        $items = $this->jdih->latest($props['jenis'], $props['status'], $props['limit']);

        return [
            'items' => array_map(fn (LegalDocumentItem $item) => $item->toArray(), $items),
            'index_url' => $this->jdih->indexUrl($props['jenis']),
        ];
    }
}
