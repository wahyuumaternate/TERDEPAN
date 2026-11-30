<?php

namespace Modules\Penugasan\Enums;

enum KetepatanWaktu: string
{
    case TepatWaktu = 'tepat_waktu';
    case Terlambat = 'terlambat';

    public function label(): string
    {
        return match ($this) {
            self::TepatWaktu => 'Tepat Waktu',
            self::Terlambat => 'Terlambat',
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
