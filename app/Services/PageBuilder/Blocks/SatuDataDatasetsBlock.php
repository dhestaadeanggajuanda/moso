<?php

namespace App\Services\PageBuilder\Blocks;

use App\Services\SatuData\DatasetItem;
use App\Services\SatuData\SatuDataApiService;
use Illuminate\Validation\Rule;

/**
 * Dataset terbaru dari Satu Data (CKAN), opsional dibatasi ke satu organisasi.
 *
 * Contoh props tersimpan:
 * {"title": "Data Terbuka", "limit": 6, "columns": 3, "organization": "dinas-kesehatan-dan-keluarga-berencana"}
 */
class SatuDataDatasetsBlock extends AbstractBlock
{
    public function __construct(private SatuDataApiService $satuData) {}

    public function type(): string
    {
        return 'SatuDataDatasets';
    }

    public function label(): string
    {
        return 'Dataset Satu Data';
    }

    public function description(): string
    {
        return 'Dataset terbaru dari portal Satu Data Kota Singkawang, bisa dibatasi ke satu organisasi (dinas).';
    }

    public function defaults(): array
    {
        return [
            'title' => 'Data Terbuka',
            'limit' => 6,
            'columns' => 3,
            'organization' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'limit' => ['required', 'integer', 'between:1,12'],
            'columns' => ['required', 'integer', Rule::in([2, 3])],
            'organization' => ['nullable', 'string', 'regex:'.SatuDataApiService::ORGANIZATION_PATTERN],
        ];
    }

    public function messages(): array
    {
        return [
            'organization.regex' => 'Organisasi hanya boleh huruf kecil, angka, garis bawah, dan tanda hubung (2 sampai 100 karakter).',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul blok',
            'limit' => 'jumlah dataset',
            'columns' => 'jumlah kolom',
            'organization' => 'organisasi',
        ];
    }

    public function normalize(array $props): array
    {
        $props = parent::normalize($props);

        return [
            'title' => filled($props['title']) ? (string) $props['title'] : null,
            'limit' => (int) $props['limit'],
            'columns' => (int) $props['columns'],
            'organization' => filled($props['organization']) ? (string) $props['organization'] : null,
        ];
    }

    public function hydrate(array $props): ?array
    {
        $props = $this->normalize($props);

        $items = $this->satuData->latest($props['organization'], $props['limit']);

        return [
            'items' => array_map(fn (DatasetItem $item) => $item->toArray(), $items),
            'index_url' => $this->satuData->indexUrl($props['organization']),
        ];
    }
}
