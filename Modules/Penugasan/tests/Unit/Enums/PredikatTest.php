<?php

namespace Modules\Penugasan\Tests\Unit\Enums;

use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Enums\Predikat;
use Modules\Penugasan\Enums\RatingEkspektasi;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PredikatTest extends TestCase
{
    /**
     * Tabel kuadran PRD BR-6.
     *
     * @return array<string, array{RatingEkspektasi, RatingEkspektasi, Predikat}>
     */
    public static function kuadranProvider(): array
    {
        return [
            'hasil di atas, perilaku di bawah' => [RatingEkspektasi::DiAtas, RatingEkspektasi::DiBawah, Predikat::Kurang],
            'hasil di atas, perilaku sesuai' => [RatingEkspektasi::DiAtas, RatingEkspektasi::Sesuai, Predikat::Baik],
            'hasil di atas, perilaku di atas' => [RatingEkspektasi::DiAtas, RatingEkspektasi::DiAtas, Predikat::SangatBaik],
            'hasil sesuai, perilaku di bawah' => [RatingEkspektasi::Sesuai, RatingEkspektasi::DiBawah, Predikat::Kurang],
            'hasil sesuai, perilaku sesuai' => [RatingEkspektasi::Sesuai, RatingEkspektasi::Sesuai, Predikat::Baik],
            'hasil sesuai, perilaku di atas' => [RatingEkspektasi::Sesuai, RatingEkspektasi::DiAtas, Predikat::Baik],
            'hasil di bawah, perilaku di bawah' => [RatingEkspektasi::DiBawah, RatingEkspektasi::DiBawah, Predikat::SangatKurang],
            'hasil di bawah, perilaku sesuai' => [RatingEkspektasi::DiBawah, RatingEkspektasi::Sesuai, Predikat::ButuhPerbaikan],
            'hasil di bawah, perilaku di atas' => [RatingEkspektasi::DiBawah, RatingEkspektasi::DiAtas, Predikat::ButuhPerbaikan],
        ];
    }

    #[DataProvider('kuadranProvider')]
    public function test_predikat_mengikuti_kuadran(RatingEkspektasi $hasilKerja, RatingEkspektasi $perilaku, Predikat $harapan): void
    {
        $this->assertSame($harapan, Predikat::dariKuadran($hasilKerja, $perilaku));
    }

    public function test_label_dan_nilai_enum(): void
    {
        $this->assertSame(
            ['di_bawah_ekspektasi', 'sesuai_ekspektasi', 'di_atas_ekspektasi'],
            RatingEkspektasi::values(),
        );
        $this->assertSame('Kurang/Misconduct', Predikat::Kurang->label());
        $this->assertCount(7, AspekBerakhlak::cases());
        $this->assertSame('Berorientasi Pelayanan', AspekBerakhlak::BerorientasiPelayanan->label());
    }
}
