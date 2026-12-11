<?php

namespace App\Services\PageBuilder\Blocks;

use App\Models\ESakip;
use App\Models\PublicDocument;
use Illuminate\Validation\Rule;

/**
 * Dokumen terbaru yang sudah terbit dari Informasi Publik (PPID), E-SAKIP, atau
 * keduanya. Berkas tidak pernah ditautkan langsung: setiap unduhan lewat route
 * aplikasi (`documents.*.download`) yang mengalihkan ke URL storage bertanda
 * tangan berumur pendek.
 *
 * Contoh props tersimpan:
 * {"title": "Dokumen Terbaru", "source": "semua", "limit": 5}
 */
class DokumenTerbaruBlock extends AbstractBlock
{
    public const SOURCES = ['ppid', 'sakip', 'semua'];

    public function type(): string
    {
        return 'DokumenTerbaru';
    }

    public function label(): string
    {
        return 'Dokumen Terbaru';
    }

    public function description(): string
    {
        return 'Dokumen terbaru dari Informasi Publik (PPID) dan/atau E-SAKIP, dengan tautan unduh.';
    }

    public function defaults(): array
    {
        return [
            'title' => 'Dokumen Terbaru',
            'source' => 'semua',
            'limit' => 5,
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'source' => ['required', Rule::in(self::SOURCES)],
            'limit' => ['required', 'integer', 'between:1,10'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul blok',
            'source' => 'sumber dokumen',
            'limit' => 'jumlah dokumen',
        ];
    }

    public function normalize(array $props): array
    {
        $props = parent::normalize($props);

        return [
            'title' => filled($props['title']) ? (string) $props['title'] : null,
            'source' => in_array($props['source'], self::SOURCES, true) ? (string) $props['source'] : 'semua',
            'limit' => (int) $props['limit'],
        ];
    }

    public function hydrate(array $props): ?array
    {
        $props = $this->normalize($props);
        $withPpid = $props['source'] !== 'sakip';
        $withSakip = $props['source'] !== 'ppid';

        $items = [];
        $links = [];

        if ($withPpid) {
            $items = [...$items, ...$this->ppid($props['limit'])];
            $links[] = ['label' => 'Semua dokumen PPID', 'url' => route('site.ppid.index')];
        }

        if ($withSakip) {
            $items = [...$items, ...$this->sakip($props['limit'])];
            $links[] = ['label' => 'Semua dokumen E-SAKIP', 'url' => route('site.sakip.index')];
        }

        // Terbaru lebih dulu; dokumen tanpa tanggal terbit tampil paling akhir.
        usort($items, fn (array $a, array $b): int => [$b['sort'], $b['id']] <=> [$a['sort'], $a['id']]);

        return [
            'items' => array_map(
                fn (array $item): array => array_diff_key($item, ['sort' => true]),
                array_slice($items, 0, $props['limit']),
            ),
            'links' => $links,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function ppid(int $limit): array
    {
        return array_values(PublicDocument::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (PublicDocument $document): array => [
                'id' => "ppid-{$document->slug}",
                'sort' => (int) $document->published_at?->getTimestamp(),
                'source' => 'ppid',
                'title' => $document->title,
                'description' => $document->description,
                'badge' => $document->category->label(),
                'year' => $document->year,
                'file_size' => $document->file_size,
                'published_at' => $document->published_at?->toIso8601String(),
                'download_url' => $document->download_url,
            ])
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sakip(int $limit): array
    {
        return array_values(ESakip::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (ESakip $document): array => [
                'id' => "sakip-{$document->id}",
                'sort' => (int) $document->published_at?->getTimestamp(),
                'source' => 'sakip',
                'title' => $document->document_title,
                'description' => null,
                'badge' => $document->document_type->label(),
                'year' => $document->year,
                'file_size' => $document->file_size,
                'published_at' => $document->published_at?->toIso8601String(),
                'download_url' => $document->download_url,
            ])
            ->all());
    }
}
