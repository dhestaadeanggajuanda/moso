<?php

namespace App\Models;

use App\Enums\PageStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BlockFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * PDF yang diunggah langsung di blok Page Builder (bucket privat).
 *
 * `path` dan `size` sengaja tidak fillable: diisi dari hasil unggahan. Hanya `uuid` yang pernah
 * sampai ke peramban. Berkas bisa dibuka publik selama ada halaman TERBIT yang memuat uuid-nya di
 * isi blok, jadi menarik halaman atau menghapus blok langsung menutup aksesnya (OWASP A01).
 *
 * @property int $id
 * @property string $uuid
 * @property string $path
 * @property string $name
 * @property int $size
 * @property int|null $uploaded_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $uploader
 */
#[Fillable(['uuid', 'name', 'uploaded_by'])]
class BlockFile extends Model
{
    /** @use HasFactory<BlockFileFactory> */
    use HasFactory;

    /**
     * Folder di bucket privat (huruf kecil, angka, tanda hubung).
     */
    public const DIRECTORY = 'berkas-halaman';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Alamat unduh publik (relatif), selalu lewat aplikasi.
     */
    public function downloadUrl(): string
    {
        return route('documents.block.download', $this->uuid, absolute: false);
    }

    /**
     * Apakah halaman terbit memuat berkas ini. Isi halaman dibaca sebagai teks mentah: uuid tidak
     * mengandung karakter yang diubah JSON, dan MySQL serta SQLite sama-sama aman begini.
     */
    public function isOnPublishedPage(): bool
    {
        return $this->pageContents(published: true)->contains(fn (string $json): bool => str_contains($json, $this->uuid));
    }

    /**
     * Apakah halaman mana pun (termasuk draf dan yang diarsipkan) masih memuat berkas ini.
     */
    public function isOnAnyPage(): bool
    {
        return $this->pageContents(published: false)->contains(fn (string $json): bool => str_contains($json, $this->uuid));
    }

    /**
     * @return LazyCollection<int, string>
     */
    private function pageContents(bool $published): LazyCollection
    {
        return DB::table('pages')
            ->when($published, fn ($query) => $query->where('status', PageStatus::Published->value)->whereNull('deleted_at'))
            ->select('content_blocks')
            ->cursor()
            ->map(fn (object $row): string => (string) $row->content_blocks);
    }
}
