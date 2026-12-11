<?php

namespace App\Services\Media;

use App\Models\Agenda;
use App\Models\Article;
use App\Models\Media;
use App\Models\Page;
use App\Models\User;

/**
 * Di mana sebuah gambar pustaka dipakai. Dasar keputusan boleh-tidaknya gambar dihapus: gambar yang
 * masih dipakai tidak dihapus, supaya artikel, agenda, atau halaman tidak berubah jadi gambar rusak.
 *
 * Pencarian berdasarkan path di bucket, yang unik per berkas (UUID).
 */
class MediaUsage
{
    private const LIMIT = 25;

    /**
     * @return list<array{type: string, label: string, url: string|null}>
     */
    public function for(Media $media, User $viewer): array
    {
        return [
            ...$this->articles($media, $viewer),
            ...$this->agendas($media),
            ...$this->pages($media),
        ];
    }

    /**
     * @return array<int, array{type: string, label: string, url: string|null}>
     */
    private function articles(Media $media, User $viewer): array
    {
        return Article::withTrashed()
            ->where(fn ($query) => $query->where('image_path', $media->path)
                ->orWhereRaw("body LIKE ? ESCAPE '!'", [$this->like($media->path)]))
            ->select(['id', 'title', 'author_id', 'status', 'deleted_at'])
            ->limit(self::LIMIT)
            ->get()
            ->map(function (Article $article) use ($viewer): array {
                // Judul draf milik orang lain tidak dibuka ke pengguna yang tidak berhak menyuntingnya.
                $visible = $viewer->exists && $viewer->can('update', $article);

                return [
                    'type' => 'Artikel',
                    'label' => $visible ? $article->title : 'Artikel milik penulis lain',
                    'url' => $visible && ! $article->trashed() ? route('admin.articles.edit', $article) : null,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{type: string, label: string, url: string|null}>
     */
    private function agendas(Media $media): array
    {
        return Agenda::query()
            ->where('image_path', $media->path)
            ->select(['id', 'title'])
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Agenda $agenda): array => [
                'type' => 'Agenda',
                'label' => $agenda->title,
                'url' => route('admin.agendas.edit', $agenda),
            ])
            ->all();
    }

    /**
     * Isi halaman berupa JSON, dan cara MySQL dan SQLite menyimpan garis miring berbeda: dicocokkan di PHP.
     *
     * @return list<array{type: string, label: string, url: string|null}>
     */
    private function pages(Media $media): array
    {
        $found = [];

        foreach (Page::query()->select(['id', 'title', 'content_blocks'])->cursor() as $page) {
            if (count($found) >= self::LIMIT) {
                break;
            }

            if (str_contains((string) json_encode($page->content_blocks, JSON_UNESCAPED_SLASHES), $media->path)) {
                $found[] = [
                    'type' => 'Halaman',
                    'label' => $page->title,
                    'url' => route('admin.pages.builder', $page),
                ];
            }
        }

        return $found;
    }

    private function like(string $path): string
    {
        // Karakter escape "!" eksplisit supaya sama di MySQL dan SQLite.
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $path).'%';
    }
}
