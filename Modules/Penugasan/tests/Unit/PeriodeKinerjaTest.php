<?php

namespace Modules\Penugasan\Tests\Unit;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Modules\Penugasan\Services\PeriodeKinerja;
use Tests\TestCase;

class PeriodeKinerjaTest extends TestCase
{
    private PeriodeKinerja $periode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periode = new PeriodeKinerja;
    }

    private function wit(string $waktu): CarbonImmutable
    {
        return CarbonImmutable::parse($waktu, 'Asia/Jayapura');
    }

    public function test_periode_dari_bulan_deadline_dalam_wit(): void
    {
        $this->assertSame(['tahun' => 2027, 'bulan' => 1], $this->periode->periodeDari($this->wit('2027-01-31 23:59:59')));
        $this->assertSame(['tahun' => 2027, 'bulan' => 2], $this->periode->periodeDari($this->wit('2027-02-01 00:00:00')));
    }

    public function test_periode_dihitung_dari_wit_walau_input_utc(): void
    {
        // 31 Jan 16:00 UTC = 1 Feb 01:00 WIT.
        $deadline = CarbonImmutable::parse('2027-01-31 16:00:00', 'UTC');

        $this->assertSame(['tahun' => 2027, 'bulan' => 2], $this->periode->periodeDari($deadline));
    }

    public function test_rentang_periode_mencakup_hari_terakhir_bulan(): void
    {
        [$awal, $akhir] = $this->periode->rentang(2028, 2);

        $this->assertSame('2028-02-01 00:00:00', $awal->format('Y-m-d H:i:s'));
        $this->assertSame('2028-02-29 23:59:59', $akhir->format('Y-m-d H:i:s'));
    }

    public function test_batas_penutupan_tanggal_5_bulan_berikutnya(): void
    {
        $this->assertSame('2027-02-05 23:59:59', $this->periode->batasPenutupan(2027, 1)->format('Y-m-d H:i:s'));
        $this->assertSame('2028-01-05 23:59:59', $this->periode->batasPenutupan(2027, 12)->format('Y-m-d H:i:s'));
    }

    public function test_batas_penutupan_mengikuti_config(): void
    {
        config(['penugasan.kinerja.tanggal_penutupan' => 10]);

        $this->assertSame('2027-02-10 23:59:59', $this->periode->batasPenutupan(2027, 1)->format('Y-m-d H:i:s'));
    }

    public function test_sudah_ditutup_tepat_setelah_batas(): void
    {
        $this->assertFalse($this->periode->sudahDitutup(2027, 1, $this->wit('2027-02-05 23:59:59.999')));
        $this->assertTrue($this->periode->sudahDitutup(2027, 1, $this->wit('2027-02-06 00:00:00')));
    }

    public function test_batas_isi_rencana_aksi_tanggal_5_bulan_berjalan(): void
    {
        $this->assertSame('2027-03-05 23:59:59', $this->periode->batasIsiRencanaAksi(2027, 3)->format('Y-m-d H:i:s'));
    }

    public function test_berlaku_model_baru_mulai_periode_config(): void
    {
        config(['penugasan.kinerja.berlaku_mulai' => '2027-01']);

        $this->assertFalse($this->periode->berlakuModelBaru(2026, 12));
        $this->assertTrue($this->periode->berlakuModelBaru(2027, 1));
        $this->assertTrue($this->periode->berlakuModelBaru(2028, 1));
    }

    public function test_bulan_tidak_valid_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->periode->rentang(2027, 13);
    }
}
