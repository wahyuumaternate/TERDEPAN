<?php

namespace Modules\Penugasan\Tests\Feature\Laporan;

use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Services\LaporanBulananService;
use Tests\TestCase;

class LaporanKegiatanKontrakTest extends TestCase
{
    use MembuatDataLaporan, RefreshDatabase;

    public function test_pegawai_kontrak_mendapat_laporan_kegiatan_tanpa_rhk_dan_rating(): void
    {
        $this->siapkanPenilaian();
        $kontrak = UserProfile::factory()->kontrak()->atasan($this->atasan)->create()->user;
        Penugasan::factory()->diterima()->create([
            'pegawai_id' => $kontrak->id, 'pemberi_tugas_id' => $this->atasan->id,
            'nama_tugas' => 'Input data harga pasar', 'deadline_terbaru' => '2027-02-10 23:59:59', 'target_value' => null,
        ]);

        $laporan = app(LaporanBulananService::class)->susun($kontrak, 2027, 2, $kontrak);

        $this->assertTrue($laporan->modeKegiatan);
        $this->assertSame([], $laporan->rhk);
        $this->assertSame([], $laporan->penutup);
        $this->assertSame('Telah menyelesaikan 1 tugas: (1) Input data harga pasar.', $laporan->tugasLainLain['realisasi']);
        $this->assertNotNull($laporan->tugasLainLain['link_bukti_dukung']);

        $this->actingAs($kontrak)->get(route('kinerja.laporan.show', ['periode' => '2027-02']))
            ->assertOk()
            ->assertSee('Laporan Kegiatan Bulanan')
            ->assertSee('Kegiatan Bulan Ini')
            ->assertDontSee('Penutup')
            ->assertDontSee('Predikat');
    }
}
