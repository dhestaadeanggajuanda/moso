<?php

namespace App\Services\PageBuilder\Blocks;

use App\Models\BlockFile;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Satu gambar (dari unggahan atau Pustaka Media) atau satu berkas PDF.
 *
 * Gambar wajib bersama teks alternatif (WCAG 1.1.1) dan disimpan sebagai path pustaka. PDF diunggah
 * ke bucket privat dan disimpan hanya sebagai uuid (`file_id`): peramban tidak pernah menerima path
 * penyimpanan, dan berkas hanya bisa dibuka lewat rute unduh selama halaman terbit memuatnya.
 * PDF tampil sebagai kartu dengan tombol yang membuka tab baru, tanpa bingkai di halaman.
 */
class BerkasTunggalBlock extends AbstractBlock
{
    public const KINDS = ['gambar', 'pdf'];

    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    public function type(): string
    {
        return 'BerkasTunggal';
    }

    public function label(): string
    {
        return 'Gambar atau PDF';
    }

    public function description(): string
    {
        return 'Satu gambar (dengan teks alternatif) atau satu berkas PDF yang bisa dibuka pengunjung di tab baru.';
    }

    public function defaults(): array
    {
        return [
            'kind' => 'gambar',
            'title' => null,
            'description' => null,
            'image_path' => null,
            'image_alt' => null,
            'file_id' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(self::KINDS)],
            'title' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:300'],
            // Kolom jenis yang tidak dipilih diabaikan, supaya sisa isian lama tidak menggagalkan simpan.
            'image_path' => ['exclude_if:kind,pdf', 'nullable', 'string', 'regex:'.HeroBannerBlock::IMAGE_PATH_PATTERN],
            'image_alt' => ['exclude_if:kind,pdf', 'nullable', 'string', 'max:160', 'required_with:image_path'],
            'file_id' => ['exclude_if:kind,gambar', 'nullable', 'string', 'regex:'.self::UUID_PATTERN, Rule::exists('block_files', 'uuid')],
        ];
    }

    public function messages(): array
    {
        return [
            'kind.in' => 'Pilih gambar atau PDF.',
            'image_path.regex' => 'Gambar tidak valid. Pilih atau unggah ulang gambarnya.',
            'image_alt.required_with' => 'Teks alternatif wajib diisi supaya gambar bisa dibaca pembaca layar.',
            'file_id.regex' => 'Berkas PDF tidak valid. Unggah ulang berkasnya.',
            'file_id.exists' => 'Berkas PDF tidak ditemukan. Unggah ulang berkasnya.',
        ];
    }

    public function attributes(): array
    {
        return [
            'kind' => 'jenis berkas',
            'title' => 'judul',
            'description' => 'keterangan',
            'image_alt' => 'teks alternatif gambar',
            'file_id' => 'berkas PDF',
        ];
    }

    public function normalize(array $props): array
    {
        $props = parent::normalize($props);
        $kind = in_array($props['kind'], self::KINDS, true) ? $props['kind'] : 'gambar';

        return [
            'kind' => $kind,
            'title' => $this->text($props['title']),
            'description' => $this->text($props['description']),
            // Hanya isian jenis yang dipilih yang disimpan.
            'image_path' => $kind === 'gambar' ? $this->text($props['image_path']) : null,
            'image_alt' => $kind === 'gambar' ? $this->text($props['image_alt']) : null,
            'file_id' => $kind === 'pdf' ? $this->uuid($props['file_id']) : null,
        ];
    }

    /**
     * `image`: URL gambar beserta ukurannya bila tercatat di pustaka (untuk menyisakan ruang saat
     * memuat). `file`: nama, ukuran, dan alamat unduh PDF. Salah satunya null; keduanya null berarti
     * isinya belum ada atau tidak valid dan tema tidak merender apa pun.
     *
     * @return array{image: array{url: string, width: int|null, height: int|null}|null, file: array{name: string, size: int, url: string}|null}|null
     */
    public function hydrate(array $props): ?array
    {
        $props = $this->normalize($props);

        if ($props['kind'] === 'gambar') {
            $path = $props['image_path'];

            if ($path === null || preg_match(HeroBannerBlock::IMAGE_PATH_PATTERN, $path) !== 1) {
                return null;
            }

            $media = Media::query()->where('path', $path)->first(['width', 'height']);

            return [
                'image' => [
                    'url' => Storage::disk('s3')->url($path),
                    'width' => $media?->width,
                    'height' => $media?->height,
                ],
                'file' => null,
            ];
        }

        $file = $props['file_id'] === null ? null : BlockFile::query()->where('uuid', $props['file_id'])->first();

        return $file === null ? null : [
            'image' => null,
            'file' => ['name' => $file->name, 'size' => $file->size, 'url' => $file->downloadUrl()],
        ];
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function uuid(mixed $value): ?string
    {
        $value = is_string($value) ? strtolower(trim($value)) : '';

        return preg_match(self::UUID_PATTERN, $value) === 1 ? $value : null;
    }
}
