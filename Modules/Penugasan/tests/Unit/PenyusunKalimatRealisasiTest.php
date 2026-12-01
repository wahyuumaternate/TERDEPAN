<?php

namespace Modules\Penugasan\Tests\Unit;

use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Services\PenyusunKalimatRealisasi;
use Tests\TestCase;

class PenyusunKalimatRealisasiTest extends TestCase
{
    private function tugas(string $nama, ?float $capaian = null, ?string $satuan = null): Penugasan
    {
        return new Penugasan(['nama_tugas' => $nama, 'capaian_kuantitas' => $capaian, 'satuan' => $satuan]);
    }

    private function susun(array $tugas): string
    {
        return app(PenyusunKalimatRealisasi::class)->susun(collect($tugas));
    }

    public function test_satu_satuan(): void
    {
        $this->assertSame(
            'Telah disusun 3 laporan: (1) Monev UMKM; (2) Monev pangan.',
            $this->susun([$this->tugas('Monev UMKM', 1, 'laporan'), $this->tugas('Monev pangan.', 2, 'Laporan')]),
        );
    }

    public function test_banyak_satuan_dan_tanpa_target_digabung(): void
    {
        $this->assertSame(
            'Telah disusun 1,5 dokumen: (1) Draf RKPD; serta telah disusun 2 laporan: (1) Monev; serta telah menyelesaikan 1 tugas: (1) Notulis rapat.',
            $this->susun([
                $this->tugas('Draf RKPD', 1.5, 'dokumen'),
                $this->tugas('Monev', 2, 'laporan'),
                $this->tugas('Notulis rapat'),
            ]),
        );
    }

    public function test_tanpa_target(): void
    {
        $this->assertSame(
            'Telah menyelesaikan 2 tugas: (1) Notulis rapat; (2) Mendampingi kunjungan.',
            $this->susun([$this->tugas('Notulis rapat'), $this->tugas('Mendampingi   kunjungan')]),
        );
    }

    public function test_kosong(): void
    {
        $this->assertSame('', $this->susun([]));
    }
}
