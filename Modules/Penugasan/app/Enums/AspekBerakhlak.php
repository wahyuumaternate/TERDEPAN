<?php

namespace Modules\Penugasan\Enums;

/**
 * Tujuh nilai inti ASN BerAKHLAK, urutan sesuai akronimnya.
 */
enum AspekBerakhlak: string
{
    case BerorientasiPelayanan = 'berorientasi_pelayanan';
    case Akuntabel = 'akuntabel';
    case Kompeten = 'kompeten';
    case Harmonis = 'harmonis';
    case Loyal = 'loyal';
    case Adaptif = 'adaptif';
    case Kolaboratif = 'kolaboratif';

    public function label(): string
    {
        return match ($this) {
            self::BerorientasiPelayanan => 'Berorientasi Pelayanan',
            self::Akuntabel => 'Akuntabel',
            self::Kompeten => 'Kompeten',
            self::Harmonis => 'Harmonis',
            self::Loyal => 'Loyal',
            self::Adaptif => 'Adaptif',
            self::Kolaboratif => 'Kolaboratif',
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
