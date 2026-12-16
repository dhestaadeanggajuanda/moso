<?php

namespace App\Enums;

/**
 * Periode laporan Survei Kepuasan Masyarakat (SKM) dalam satu tahun.
 */
enum SurveyPeriod: string
{
    case Tahunan = 'tahunan';
    case Semester1 = 'semester-1';
    case Semester2 = 'semester-2';
    case Triwulan1 = 'triwulan-1';
    case Triwulan2 = 'triwulan-2';
    case Triwulan3 = 'triwulan-3';
    case Triwulan4 = 'triwulan-4';

    public function label(): string
    {
        return match ($this) {
            self::Tahunan => 'Tahunan',
            self::Semester1 => 'Semester I',
            self::Semester2 => 'Semester II',
            self::Triwulan1 => 'Triwulan I',
            self::Triwulan2 => 'Triwulan II',
            self::Triwulan3 => 'Triwulan III',
            self::Triwulan4 => 'Triwulan IV',
        };
    }

    /**
     * Urutan tampil dalam satu tahun: laporan tahunan dulu, lalu semester, lalu triwulan.
     */
    public function order(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $period) => ['value' => $period->value, 'label' => $period->label()],
            self::cases(),
        );
    }
}
