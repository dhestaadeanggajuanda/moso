<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Media;
use App\Models\User;

/**
 * Pustaka media: siapa pun yang boleh mengunggah boleh melihat dan memakai semua gambar (bucketnya
 * publik). Mengubah dan menghapus hanya untuk pengunggahnya atau pengelola media.
 */
class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::MediaUpload);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::MediaUpload);
    }

    public function update(User $user, Media $media): bool
    {
        return $this->owns($user, $media) || $user->can(PermissionName::MediaManage);
    }

    public function delete(User $user, Media $media): bool
    {
        return $this->update($user, $media);
    }

    private function owns(User $user, Media $media): bool
    {
        return $user->can(PermissionName::MediaUpload) && $media->uploaded_by === $user->id;
    }
}
