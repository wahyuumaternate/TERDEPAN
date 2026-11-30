<?php

namespace Modules\Penugasan\Enums;

enum HasilVerifikasi: string
{
    case Diterima = 'diterima';
    case Revisi = 'revisi';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Diterima => 'Diterima',
            self::Revisi => 'Revisi',
            self::Ditolak => 'Ditolak',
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
