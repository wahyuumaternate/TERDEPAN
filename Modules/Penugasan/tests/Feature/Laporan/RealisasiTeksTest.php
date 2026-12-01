<?php

namespace Modules\Penugasan\Tests\Feature\Laporan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\RealisasiTeks;
use Modules\Penugasan\Services\LaporanBulananService;
use Tests\TestCase;

class RealisasiTeksTest extends TestCase
{
    use MembuatDataLaporan, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanLaporan();
        $this->tugasRa($this->ra1, 'Monev UMKM');
    }

    private function realisasi(): array
    {
        return app(LaporanBulananService::class)->susun($this->pegawai, 2027, 2, $this->pegawai)->rhk[0]['rencana_aksi'][0];
    }

    public function test_suntingan_tersimpan_dipakai_dan_bisa_dikembalikan(): void
    {
        $url = route('kinerja.laporan.realisasi.simpan', $this->ra1);

        $this->actingAs($this->pegawai)->putJson($url, ['teks_realisasi' => '  Telah disusun laporan monev UMKM triwulan III.  '])->assertOk();
        $ra = $this->realisasi();
        $this->assertSame('Telah disusun laporan monev UMKM triwulan III.', $ra['realisasi']);
        $this->assertTrue($ra['is_disunting']);
        $this->assertSame('Telah menyelesaikan 1 tugas: (1) Monev UMKM.', $ra['realisasi_otomatis']);

        $this->actingAs($this->pegawai)->putJson($url, ['teks_realisasi' => 'Versi kedua.'])->assertOk();
        $this->assertSame(1, RealisasiTeks::query()->count());

        $this->actingAs($this->pegawai)->deleteJson($url)->assertOk();
        $this->assertFalse($this->realisasi()['is_disunting']);
        $this->assertSame('Telah menyelesaikan 1 tugas: (1) Monev UMKM.', $this->realisasi()['realisasi']);
    }

    public function test_kosong_ditolak(): void
    {
        $this->actingAs($this->pegawai)->putJson(route('kinerja.laporan.realisasi.simpan', $this->ra1), ['teks_realisasi' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('teks_realisasi');
    }

    public function test_orang_lain_dan_atasan_tidak_boleh_menyunting(): void
    {
        $url = route('kinerja.laporan.realisasi.simpan', $this->ra1);

        $this->actingAs($this->atasan)->putJson($url, ['teks_realisasi' => 'Disunting atasan'])->assertForbidden();
        $this->actingAs($this->buatAtasan())->deleteJson($url)->assertForbidden();
    }

    public function test_periode_dikunci_tidak_bisa_disunting(): void
    {
        PenilaianPeriodik::factory()->untukPeriode(2027, 2)->dikunci()->create(['pegawai_id' => $this->pegawai->id]);

        $this->actingAs($this->pegawai)->putJson(route('kinerja.laporan.realisasi.simpan', $this->ra1), ['teks_realisasi' => 'Terlambat'])->assertForbidden();
        $this->actingAs($this->pegawai, 'sanctum')->putJson("/api/v1/kinerja/laporan/rencana-aksi/{$this->ra1->id}/realisasi", ['teks_realisasi' => 'Terlambat'])
            ->assertForbidden()
            ->assertJsonPath('status', false);
    }
}
