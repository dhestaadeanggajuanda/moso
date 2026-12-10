<?php

namespace App\Support;

/**
 * Menentukan tema untuk satu halaman publik.
 *
 * Urutan: tema halaman → tema aktif di pengaturan (theme.active) → tema
 * bawaan. Hanya tema yang dikompilasi (config themes.enabled) yang diterima,
 * sehingga nilai dari database tidak pernah bisa menunjuk path sembarang.
 */
class ThemeResolver
{
    /** Kunci pengaturan situs untuk tema aktif. */
    public const SETTING_KEY = 'theme.active';

    public function __construct(private Settings $settings) {}

    /**
     * @return list<string>
     */
    public function enabled(): array
    {
        /** @var list<string> */
        return config('themes.enabled');
    }

    /**
     * Tema yang dikompilasi beserta nama dan deskripsi untuk pilihan di Pengaturan.
     * Tema tanpa entri di config themes.labels tampil dengan namanya apa adanya.
     *
     * @return list<array{value: string, label: string, description: string}>
     */
    public function options(): array
    {
        /** @var array<string, array{label?: string, description?: string}> $labels */
        $labels = config('themes.labels', []);

        return array_map(fn (string $name): array => [
            'value' => $name,
            'label' => $labels[$name]['label'] ?? $name,
            'description' => $labels[$name]['description'] ?? '',
        ], $this->enabled());
    }

    public function resolve(?string $preferred = null): string
    {
        foreach ([$preferred, $this->settings->get(self::SETTING_KEY)] as $candidate) {
            if ($candidate !== null && in_array($candidate, $this->enabled(), true)) {
                return $candidate;
            }
        }

        return (string) config('themes.default');
    }
}
