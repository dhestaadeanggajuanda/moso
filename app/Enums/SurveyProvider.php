<?php

namespace App\Enums;

use App\Support\Settings;

/**
 * Sumber Survei Kepuasan Masyarakat di halaman /survei, dipilih Super Admin di Pengaturan.
 *
 * - Spbe: formulir SPBE Survei Digital dimuat dalam jendela (modal) di halaman ini.
 *   Alamat embed-nya hanya berfungsi di domain yang didaftarkan di SPBE, dan host-nya
 *   harus diizinkan admin server lewat CSP_FRAME_SRC.
 * - Link: tautan ke survei di situs lain (mis. formulir daring), dibuka di tab baru.
 *
 * Tanpa pilihan (nilai kosong) halaman /survei menampilkan keterangan "belum dibuka".
 */
enum SurveyProvider: string
{
    case Spbe = 'spbe';
    case Link = 'link';

    public const PROVIDER_KEY = 'survey.provider';

    public const SPBE_URL_KEY = 'survey.spbe_url';

    public const LINK_URL_KEY = 'survey.link_url';

    /** Nilai radio untuk "tidak ditampilkan"; tidak pernah disimpan. */
    public const NONE = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Spbe => 'SPBE Survei Digital (formulir di jendela)',
            self::Link => 'Tautan survei lain (tab baru)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Spbe => 'Formulir dimuat di jendela di atas halaman saat tombol ditekan. Alamat embed hanya berlaku di domain yang didaftarkan di surveidigital.spbe.go.id.',
            self::Link => 'Tombol membuka survei di tab baru, mis. formulir daring. Alamat harus diawali https://.',
        };
    }

    /**
     * @return list<string>
     */
    public static function settingKeys(): array
    {
        return [self::PROVIDER_KEY, self::SPBE_URL_KEY, self::LINK_URL_KEY];
    }

    public static function current(): ?self
    {
        return self::tryFrom((string) app(Settings::class)->get(self::PROVIDER_KEY));
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return [
            [
                'value' => self::NONE,
                'label' => 'Tidak ditampilkan',
                'description' => 'Halaman /survei menampilkan keterangan bahwa survei belum dibuka.',
            ],
            ...array_map(
                fn (self $provider) => ['value' => $provider->value, 'label' => $provider->label(), 'description' => $provider->description()],
                self::cases(),
            ),
        ];
    }
}
