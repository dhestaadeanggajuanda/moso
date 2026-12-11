<?php

namespace App\Services\Workflow;

use App\Enums\ArticleStatus;
use App\Enums\PermissionName;
use App\Models\Article;
use App\Models\User;

/**
 * Jumlah artikel yang menunggu tindakan seorang pengguna (null bila bukan tugasnya).
 * Dipakai daftar Artikel dan Dashboard.
 */
class ReviewQueue
{
    /**
     * @return array{submitted: int|null, ready_to_publish: int|null}
     */
    public function for(User $user): array
    {
        $count = fn (ArticleStatus $status): int => Article::query()->where('status', $status)->count();

        return [
            'submitted' => $user->can(PermissionName::ArticlesReview) || $user->can(PermissionName::ArticlesPublish)
                ? $count(ArticleStatus::Submitted)
                : null,
            'ready_to_publish' => $user->can(PermissionName::ArticlesPublish)
                ? $count(ArticleStatus::ReadyToPublish)
                : null,
        ];
    }
}
