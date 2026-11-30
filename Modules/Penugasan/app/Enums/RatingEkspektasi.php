<?php

namespace Modules\Penugasan\Enums;

/**
 * Rating tiga tingkat PermenPANRB 6/2022, dipakai untuk kualitas hasil tugas,
 * rating hasil kerja, dan rating perilaku kerja.
 */
enum RatingEkspektasi: string
{
    case DiBawah = 'di_bawah_ekspektasi';
    case Sesuai = 'sesuai_ekspektasi';
    case DiAtas = 'di_atas_ekspektasi';

    public function label(): string
    {
        return match ($this) {
            self::DiBawah => 'Di Bawah Ekspektasi',
            self::Sesuai => 'Sesuai Ekspektasi',
            self::DiAtas => 'Di Atas Ekspektasi',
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
