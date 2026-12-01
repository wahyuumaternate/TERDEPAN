<?php

namespace Modules\Penugasan\Tests\Unit;

use InvalidArgumentException;
use Modules\Penugasan\Services\NormalisasiDeadline;
use Tests\TestCase;

class NormalisasiDeadlineTest extends TestCase
{
    private function normalisasi(): NormalisasiDeadline
    {
        return app(NormalisasiDeadline::class);
    }

    public function test_tanggal_tanpa_jam_menjadi_235959_wit(): void
    {
        $hasil = $this->normalisasi()->dariInput('2027-03-10');

        $this->assertSame('2027-03-10 23:59:59', $hasil->format('Y-m-d H:i:s'));
        $this->assertSame('Asia/Jayapura', $hasil->getTimezone()->getName());
    }

    public function test_tanggal_dengan_jam_menit_berdetik_nol(): void
    {
        $this->assertSame('2027-03-10 14:00:00', $this->normalisasi()->dariInput('2027-03-10 14:00')->format('Y-m-d H:i:s'));
        $this->assertSame('2027-03-10 14:00:00', $this->normalisasi()->dariInput('2027-03-10T14:00')->format('Y-m-d H:i:s'));
        $this->assertSame('2027-03-10 14:00:30', $this->normalisasi()->dariInput('2027-03-10 14:00:30')->format('Y-m-d H:i:s'));
    }

    public function test_format_salah_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->normalisasi()->dariInput('10-03-2027');
    }

    public function test_tanggal_tidak_ada_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->normalisasi()->dariInput('2027-02-30');
    }

    public function test_untuk_validasi_menggabungkan_jam_terpisah_dan_meneruskan_input_salah(): void
    {
        $this->assertSame('2027-03-10 08:30:00', $this->normalisasi()->normalisasiUntukValidasi('2027-03-10', '08:30'));
        $this->assertSame('2027-03-10 23:59:59', $this->normalisasi()->normalisasiUntukValidasi('2027-03-10', ''));
        $this->assertSame('besok', $this->normalisasi()->normalisasiUntukValidasi('besok'));
    }
}
