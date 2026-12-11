<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTwoFactorForPrivilegedRoles;
use App\Models\Agenda;
use App\Models\Article;
use App\Models\Media;
use App\Models\Service;
use App\Models\User;
use App\Services\Workflow\ReviewQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman awal panel admin: ringkasan yang relevan dengan peran pengguna. Setiap kartu hanya
 * dihitung dan dikirim bila pengguna berhak melihatnya, sama seperti menu di sidebar.
 */
class DashboardController extends Controller
{
    private const RECENT_ARTICLES = 5;

    private const UPCOMING_AGENDAS = 4;

    public function __invoke(Request $request, ReviewQueue $queue): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'articles' => $user->can('viewAny', Article::class) ? $this->articles($user, $queue) : null,
            'agendas' => $user->can('viewAny', Agenda::class) ? $this->agendas() : null,
            'services' => $user->can('viewAny', Service::class) ? $this->services() : null,
            'media' => $user->can('viewAny', Media::class) ? $this->media() : null,
            'shortcuts' => [
                'article' => $user->can('create', Article::class),
                'agenda' => $user->can('create', Agenda::class),
                'media' => $user->can('create', Media::class),
            ],
            'twoFactorRequired' => EnsureTwoFactorForPrivilegedRoles::mustEnableTwoFactor($request),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function articles(User $user, ReviewQueue $queue): array
    {
        // Kontributor dan Penulis hanya melihat artikelnya sendiri (sama dengan daftar Artikel).
        $visible = fn (): Builder => Article::query()
            ->unless($user->can(PermissionName::ArticlesUpdateAny), fn (Builder $query) => $query->whereBelongsTo($user, 'author'));

        /** @var array<string, int> $perStatus */
        $perStatus = $visible()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();

        return [
            'mine_only' => ! $user->can(PermissionName::ArticlesUpdateAny),
            'queue' => $queue->for($user),
            'statuses' => collect(ArticleStatus::cases())
                ->map(fn (ArticleStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                    'count' => $perStatus[$status->value] ?? 0,
                ])
                ->all(),
            'recent' => $visible()
                ->select(['id', 'title', 'status', 'author_id', 'updated_at'])
                ->latest('updated_at')
                ->latest('id')
                ->limit(self::RECENT_ARTICLES)
                ->get()
                ->map(fn (Article $article) => [
                    'id' => $article->id,
                    'title' => $article->title,
                    'status' => ['value' => $article->status->value, 'label' => $article->status->label()],
                    'updated_at' => $article->updated_at?->toIso8601String(),
                    // Yang tidak boleh diubah dibuka di halaman tinjau.
                    'url' => $user->can('update', $article)
                        ? route('admin.articles.edit', $article)
                        : route('admin.articles.show', $article),
                ])
                ->all(),
        ];
    }

    /**
     * @return array{total: int, upcoming: list<array{id: int, title: string, start_at: string, location: string|null}>}
     */
    private function agendas(): array
    {
        $upcoming = Agenda::query()->upcoming();

        return [
            'total' => (clone $upcoming)->count(),
            'upcoming' => array_values($upcoming
                ->select(['id', 'title', 'start_at', 'location'])
                ->limit(self::UPCOMING_AGENDAS)
                ->get()
                ->map(fn (Agenda $agenda) => [
                    'id' => $agenda->id,
                    'title' => $agenda->title,
                    'start_at' => $agenda->start_at->toIso8601String(),
                    'location' => $agenda->location,
                ])
                ->all()),
        ];
    }

    /**
     * @return array{total: int, published: int}
     */
    private function services(): array
    {
        return [
            'total' => Service::query()->count(),
            'published' => Service::query()->where('is_published', true)->count(),
        ];
    }

    /**
     * @return array{total: int, without_alt: int}
     */
    private function media(): array
    {
        return [
            'total' => Media::query()->count(),
            // Teks alternatif kosong: yang paling perlu dilengkapi demi pembaca layar.
            'without_alt' => Media::query()->where(fn (Builder $query) => $query->whereNull('alt')->orWhere('alt', ''))->count(),
        ];
    }
}
