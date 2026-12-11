<?php

namespace App\Services\PageBuilder\Blocks;

use App\Support\SafeUrl;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Kotak pengumuman singkat di sebuah halaman, dengan tingkat info atau penting
 * dan tanggal kedaluwarsa opsional. Setelah lewat tanggal itu (sampai akhir
 * harinya, zona waktu aplikasi) blok tidak dirender tema.
 *
 * Isi berupa teks polos: tema menampilkannya dengan {{ }}, tidak pernah v-html.
 */
class PengumumanBlock extends AbstractBlock
{
    public const LEVELS = ['info', 'penting'];

    public function type(): string
    {
        return 'Pengumuman';
    }

    public function label(): string
    {
        return 'Pengumuman';
    }

    public function description(): string
    {
        return 'Kotak pengumuman singkat (info atau penting) dengan tautan dan tanggal kedaluwarsa opsional.';
    }

    public function defaults(): array
    {
        return [
            'title' => 'Pengumuman',
            'body' => 'Tulis isi pengumuman di sini.',
            'level' => 'info',
            'link_label' => null,
            'link_url' => null,
            'expires_on' => null,
        ];
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:500'],
            'level' => ['required', Rule::in(self::LEVELS)],
            'link_label' => ['nullable', 'string', 'max:40', 'required_with:link_url'],
            'link_url' => ['nullable', 'string', 'max:500', 'regex:'.SafeUrl::PATTERN, 'required_with:link_label'],
            'expires_on' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'link_url.regex' => SafeUrl::MESSAGE,
            'link_url.required_with' => 'Isi alamat tautan bila teks tautan diisi.',
            'link_label.required_with' => 'Isi teks tautan bila alamat tautan diisi.',
            'expires_on.date_format' => 'Tanggal kedaluwarsa harus berformat tahun-bulan-tanggal (mis. 2026-12-31).',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul pengumuman',
            'body' => 'isi pengumuman',
            'level' => 'tingkat',
            'link_label' => 'teks tautan',
            'link_url' => 'alamat tautan',
            'expires_on' => 'tanggal kedaluwarsa',
        ];
    }

    public function normalize(array $props): array
    {
        $props = parent::normalize($props);
        $hasLink = filled($props['link_url']) && filled($props['link_label']);

        return [
            'title' => (string) $props['title'],
            'body' => (string) $props['body'],
            'level' => in_array($props['level'], self::LEVELS, true) ? (string) $props['level'] : 'info',
            'link_label' => $hasLink ? (string) $props['link_label'] : null,
            'link_url' => $hasLink ? (string) $props['link_url'] : null,
            'expires_on' => filled($props['expires_on']) ? (string) $props['expires_on'] : null,
        ];
    }

    /**
     * `active` dihitung di server supaya tema tidak perlu tahu zona waktu.
     */
    public function hydrate(array $props): ?array
    {
        $expiresOn = $this->normalize($props)['expires_on'];

        return ['active' => $expiresOn === null || ! now()->greaterThan($this->endOfDay($expiresOn))];
    }

    private function endOfDay(string $date): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $date, config('app.timezone'))->endOfDay();
    }
}
