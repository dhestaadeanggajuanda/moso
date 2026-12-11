<?php

namespace App\Services\PageBuilder\Blocks;

use Illuminate\Support\Facades\Storage;

/**
 * Profil satu pimpinan: foto, nama, jabatan, sambutan singkat, visi, dan misi.
 * Semua teks polos (baris kosong memisahkan paragraf sambutan); foto dari
 * unggahan atau Pustaka Media. Nama dan jabatan dipakai tema sebagai teks
 * alternatif foto bila `photo_alt` kosong.
 */
class ProfilPimpinanBlock extends AbstractBlock
{
    public const MAX_MISSIONS = 10;

    public function type(): string
    {
        return 'ProfilPimpinan';
    }

    public function label(): string
    {
        return 'Profil Pimpinan';
    }

    public function description(): string
    {
        return 'Foto, nama, jabatan, sambutan singkat, serta visi dan misi pimpinan.';
    }

    /**
     * Nama dan jabatan sengaja kosong: halaman tidak bisa disimpan sebelum
     * diisi, jadi nama contoh tidak terbit sebagai pimpinan sungguhan.
     */
    public function defaults(): array
    {
        return [
            'title' => 'Profil Pimpinan',
            'name' => '',
            'position' => '',
            'photo_path' => null,
            'photo_alt' => null,
            'greeting' => null,
            'vision' => null,
            'missions' => [],
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'position' => ['required', 'string', 'max:120'],
            'photo_path' => ['nullable', 'string', 'regex:'.HeroBannerBlock::IMAGE_PATH_PATTERN],
            'photo_alt' => ['nullable', 'string', 'max:160'],
            'greeting' => ['nullable', 'string', 'max:1500'],
            'vision' => ['nullable', 'string', 'max:500'],
            'missions' => ['present', 'array', 'max:'.self::MAX_MISSIONS],
            'missions.*' => ['required', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo_path.regex' => 'Foto tidak valid. Pilih atau unggah ulang fotonya.',
            'missions.max' => 'Maksimal '.self::MAX_MISSIONS.' misi.',
            'missions.*.required' => 'Misi :position belum diisi.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul blok',
            'name' => 'nama',
            'position' => 'jabatan',
            'photo_alt' => 'teks alternatif foto',
            'greeting' => 'sambutan',
            'vision' => 'visi',
            'missions' => 'misi',
        ];
    }

    public function normalize(array $props): array
    {
        $props = parent::normalize($props);
        $missions = is_array($props['missions']) ? array_slice($props['missions'], 0, self::MAX_MISSIONS) : [];

        return [
            'title' => $this->text($props['title']),
            'name' => $this->text($props['name']) ?? '',
            'position' => $this->text($props['position']) ?? '',
            'photo_path' => $this->text($props['photo_path']),
            'photo_alt' => $this->text($props['photo_alt']),
            'greeting' => $this->text($props['greeting']),
            'vision' => $this->text($props['vision']),
            'missions' => array_values(array_map(fn (mixed $mission): string => $this->text($mission) ?? '', $missions)),
        ];
    }

    /**
     * @return array{photo_url: string|null}
     */
    public function hydrate(array $props): ?array
    {
        $path = $this->normalize($props)['photo_path'];

        return [
            'photo_url' => $path !== null && preg_match(HeroBannerBlock::IMAGE_PATH_PATTERN, $path) === 1
                ? Storage::disk('s3')->url($path)
                : null,
        ];
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
