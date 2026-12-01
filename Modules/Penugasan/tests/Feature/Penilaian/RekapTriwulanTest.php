<?php

namespace Modules\Penugasan\Tests\Feature\Penilaian;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Services\PenilaianPeriodikService;
use Tests\TestCase;

class RekapTriwulanTest extends TestCase
{
    use MembuatDataPenilaian, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPenilaian();
    }

    public function test_menjumlahkan_tiga_bulan_dan_menerapkan_aturan_pada_total(): void
    {
        $this->tugasDiterima('2027-01-10', RatingEkspektasi::DiAtas);
        $this->tugasDiterima('2027-02-10', RatingEkspektasi::DiAtas);
        $this->tugasDiterima('2027-03-02', RatingEkspektasi::Sesuai);
        $this->tugasDiterima('2027-04-02');

        $rekap = app(PenilaianPeriodikService::class)->rekapTriwulan($this->pegawai, 2027, 1);

        $this->assertSame([1, 2, 3], array_keys($rekap['bulan']));
        $this->assertSame(3, $rekap['total']['jumlah_tugas']);
        $this->assertSame(2, $rekap['total']['jumlah_kualitas_di_atas']);
        $this->assertSame(100.0, $rekap['total']['persentase_tepat_waktu']);
        $this->assertSame(RatingEkspektasi::DiAtas, $rekap['rekomendasi']['rating'], 'per bulan hanya 1 tugas, total memenuhi minimal 3');
    }

    public function test_api_triwulan_untuk_penilai(): void
    {
        $this->tugasDiterima('2027-01-10');

        $this->actingAs($this->atasan, 'sanctum')
            ->getJson("/api/v1/kinerja/penilaian/{$this->pegawai->id}/2027/triwulan/1")
            ->assertOk()
            ->assertJsonPath('data.total.jumlah_tugas', 1);

        $this->actingAs($this->buatAtasan(), 'sanctum')
            ->getJson("/api/v1/kinerja/penilaian/{$this->pegawai->id}/2027/triwulan/1")
            ->assertForbidden();
    }
}
