<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Satu gambar di pustaka media (bucket publik).
 *
 * @property int $id
 * @property string $path
 * @property string $folder
 * @property string|null $name
 * @property string|null $alt
 * @property int|null $size
 * @property int|null $width
 * @property int|null $height
 * @property int|null $uploaded_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $uploader
 * @property-read string $url
 */
#[Fillable(['path', 'folder', 'name', 'alt', 'size', 'width', 'height', 'uploaded_by'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    /**
     * Folder bucket publik yang dicatat pustaka (logo di `branding` sengaja tidak). Dipakai pula
     * oleh polanya di HeroBannerBlock::IMAGE_PATH_PATTERN; tesnya menjaga keduanya tetap sama.
     */
    public const FOLDERS = ['media', 'articles', 'agendas', 'page-builder'];

    protected $table = 'media';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Cari berdasarkan nama, teks alternatif, atau path. Karakter escape "!" eksplisit supaya
     * "%" dan "_" dari pengguna diperlakukan biasa, sama di MySQL dan SQLite.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(fn (Builder $q) => $q
            ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
            ->orWhereRaw("alt LIKE ? ESCAPE '!'", [$pattern])
            ->orWhereRaw("path LIKE ? ESCAPE '!'", [$pattern]));
    }

    /**
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => Storage::disk('s3')->url($this->path));
    }
}
