<?php

namespace App\Enums;

/**
 * Mutu pelayanan menurut nilai IKM (Indeks Kepuasan Masyarakat) yang sudah dikonversi ke skala
 * 25 sampai 100, sesuai Tabel II Permenpan RB Nomor 14 Tahun 2017 (Berita Negara 708/2017):
 *
 *   A (Sangat Baik)  88,31 - 100,00
 *   B (Baik)         76,61 - 88,30
 *   C (Kurang Baik)  65,00 - 76,60
 *   D (Tidak Baik)   25,00 - 64,99
 *
 * Mutu selalu dihitung dari nilai IKM, tidak pernah diketik pengelola, supaya angka dan hurufnya
 * tidak bisa saling bertentangan. Nilai di bawah 25 tetap D.
 */
enum SurveyQuality: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';

    public static function fromIkm(float $ikm): self
    {
        // Dibulatkan ke dua desimal seperti penulisan di tabel, supaya 88,305 tidak jatuh di celah antar-rentang.
        $ikm = round($ikm, 2);

        return match (true) {
            $ikm >= 88.31 => self::A,
            $ikm >= 76.61 => self::B,
            $ikm >= 65.00 => self::C,
            default => self::D,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::A => 'Sangat Baik',
            self::B => 'Baik',
            self::C => 'Kurang Baik',
            self::D => 'Tidak Baik',
        };
    }
}
