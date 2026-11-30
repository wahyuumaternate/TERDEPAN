<?php

namespace Modules\Penugasan\Enums;

/**
 * Predikat kinerja periodik, ditentukan dari kuadran rating hasil kerja ×
 * rating perilaku kerja (PRD BR-6, PermenPANRB 6/2022).
 */
enum Predikat: string
{
    case SangatBaik = 'sangat_baik';
    case Baik = 'baik';
    case ButuhPerbaikan = 'butuh_perbaikan';
    case Kurang = 'kurang';
    case SangatKurang = 'sangat_kurang';

    public function label(): string
    {
        return match ($this) {
            self::SangatBaik => 'Sangat Baik',
            self::Baik => 'Baik',
            self::ButuhPerbaikan => 'Butuh Perbaikan',
            self::Kurang => 'Kurang/Misconduct',
            self::SangatKurang => 'Sangat Kurang',
        };
    }

    /**
     * | Hasil kerja \ Perilaku | Di Bawah      | Sesuai          | Di Atas         |
     * |------------------------|---------------|-----------------|-----------------|
     * | Di Atas                | Kurang        | Baik            | Sangat Baik     |
     * | Sesuai                 | Kurang        | Baik            | Baik            |
     * | Di Bawah               | Sangat Kurang | Butuh Perbaikan | Butuh Perbaikan |
     */
    public static function dariKuadran(RatingEkspektasi $hasilKerja, RatingEkspektasi $perilaku): self
    {
        return match ($hasilKerja) {
            RatingEkspektasi::DiAtas => match ($perilaku) {
                RatingEkspektasi::DiBawah => self::Kurang,
                RatingEkspektasi::Sesuai => self::Baik,
                RatingEkspektasi::DiAtas => self::SangatBaik,
            },
            RatingEkspektasi::Sesuai => match ($perilaku) {
                RatingEkspektasi::DiBawah => self::Kurang,
                RatingEkspektasi::Sesuai, RatingEkspektasi::DiAtas => self::Baik,
            },
            RatingEkspektasi::DiBawah => match ($perilaku) {
                RatingEkspektasi::DiBawah => self::SangatKurang,
                RatingEkspektasi::Sesuai, RatingEkspektasi::DiAtas => self::ButuhPerbaikan,
            },
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
