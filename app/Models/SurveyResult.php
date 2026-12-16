<?php

namespace App\Models;

use App\Enums\SurveyPeriod;
use App\Enums\SurveyQuality;
use Carbon\CarbonImmutable;
use Database\Factories\SurveyResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Hasil Survei Kepuasan Masyarakat (SKM) per tahun dan periode: nilai IKM, ringkasan,
 * infografis, dan laporan lengkap (PDF).
 *
 * `image_path`, `file_path_s3`, dan `file_size` sengaja tidak fillable: diisi dari pilihan
 * pustaka media atau hasil unggahan, bukan dari masukan formulir mentah. Berkas PDF ada di
 * disk `s3_private` dan diunduh lewat route aplikasi selama hasilnya terbit.
 *
 * @property int $id
 * @property int $year
 * @property SurveyPeriod $period
 * @property string $title
 * @property CarbonImmutable|null $published_on
 * @property float|null $ikm
 * @property list<string>|null $highlights
 * @property string|null $image_path
 * @property string|null $image_alt
 * @property string|null $file_path_s3
 * @property int $file_size
 * @property bool $is_published
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $creator
 * @property-read string|null $image_url
 */
#[Fillable(['year', 'period', 'title', 'published_on', 'ikm', 'highlights', 'image_alt', 'is_published'])]
class SurveyResult extends Model
{
    /** @use HasFactory<SurveyResultFactory> */
    use HasFactory;

    public const MAX_HIGHLIGHTS = 8;

    public const MAX_HIGHLIGHT_LENGTH = 300;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'period' => SurveyPeriod::class,
            'published_on' => 'date',
            'ikm' => 'float',
            'highlights' => 'array',
            'file_size' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Mutu pelayanan dari nilai IKM; null bila IKM belum diisi.
     */
    public function quality(): ?SurveyQuality
    {
        return $this->ikm === null ? null : SurveyQuality::fromIkm($this->ikm);
    }

    /**
     * Data untuk situs publik. Path berkas di storage tidak pernah ikut dikirim: gambar lewat
     * URL publiknya, PDF lewat route unduhan aplikasi.
     *
     * @return array{id: int, title: string, year: int, period: array{value: string, label: string}, published_on: string|null, ikm: float|null, quality: array{letter: string, label: string}|null, highlights: list<string>, image: array{url: string, alt: string}|null, pdf: array{download_url: string, size: int}|null}
     */
    public function toPublicSummary(): array
    {
        $quality = $this->quality();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'year' => $this->year,
            'period' => ['value' => $this->period->value, 'label' => $this->period->label()],
            'published_on' => $this->published_on?->toDateString(),
            'ikm' => $this->ikm,
            'quality' => $quality ? ['letter' => $quality->value, 'label' => $quality->label()] : null,
            'highlights' => $this->highlights ?? [],
            'image' => $this->image_url ? ['url' => $this->image_url, 'alt' => (string) $this->image_alt] : null,
            'pdf' => $this->file_path_s3 ? [
                'download_url' => route('documents.survey-results.download', $this->id),
                'size' => $this->file_size,
            ] : null,
        ];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->image_path
            ? Storage::disk('s3')->url($this->image_path)
            : null);
    }
}
