<?php

namespace Modules\Penugasan\Tests\Feature\Laporan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Data\LaporanBulanan;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\UmpanBalikPerilakuAspek;
use Modules\Penugasan\Models\UmpanBalikRhk;
use Modules\Penugasan\Services\LaporanBulananService;
use Tests\TestCase;

class LaporanBulananTest extends TestCase
{
    use MembuatDataLaporan, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanLaporan();
    }

    private function susun($penonton = null): LaporanBulanan
    {
        return app(LaporanBulananService::class)->susun($this->pegawai, 2027, 2, $penonton ?? $this->pegawai);
    }

    public function test_rhk_urut_sesuai_skp_dan_realisasi_hanya_dari_tugas_diterima(): void
    {
        $this->tugasRa($this->ra1, 'Monev UMKM', ['capaian_kuantitas' => 1, 'satuan' => 'laporan']);
        $this->tugasRa($this->ra1, 'Monev pangan', ['capaian_kuantitas' => 2, 'satuan' => 'laporan']);
        $this->tugasRa($this->ra1, 'Monev belum selesai', [], false);
        Penugasan::factory()->tidakDiterima()->create([
            'pegawai_id' => $this->pegawai->id, 'rencana_aksi_id' => $this->ra1->id,
            'nama_tugas' => 'Monev ditolak', 'deadline_terbaru' => '2027-02-20 23:59:59',
        ]);

        $laporan = $this->susun();

        $this->assertSame(['Tersusunnya dokumen evaluasi RKPD', 'RHK kedua tambahan'], array_column($laporan->rhk, 'teks_rhk'));
        $ra = $laporan->rhk[0]['rencana_aksi'][0];
        $this->assertSame('Telah disusun 3 laporan: (1) Monev UMKM; (2) Monev pangan.', $ra['realisasi']);
        $this->assertFalse($ra['belum_ada_realisasi']);
        $this->assertCount(4, $laporan->rhk[0]['tugas']);
        $this->assertTrue($laporan->rhk[1]['rencana_aksi'][0]['belum_ada_realisasi']);
        $this->assertSame('', $laporan->rhk[1]['rencana_aksi'][0]['realisasi']);
    }

    public function test_tugas_lain_lain_terpisah(): void
    {
        $this->tugasDiterima('2027-02-11', RatingEkspektasi::Sesuai, ['nama_tugas' => 'Notulis rapat koordinasi']);
        $this->tugasRa($this->ra1, 'Monev UMKM');

        $laporan = $this->susun();

        $this->assertCount(1, $laporan->tugasLainLain['tugas']);
        $this->assertSame('Telah menyelesaikan 1 tugas: (1) Notulis rapat koordinasi.', $laporan->tugasLainLain['realisasi']);
        $this->assertNotNull($laporan->tugasLainLain['link_bukti_dukung']);
    }

    public function test_draf_menyembunyikan_penilaian_dari_pegawai_dan_final_menampilkannya(): void
    {
        $penilaian = PenilaianPeriodik::factory()->untukPeriode(2027, 2)->create(['pegawai_id' => $this->pegawai->id, 'penilai_id' => $this->atasan->id]);
        UmpanBalikRhk::factory()->create(['penilaian_periodik_id' => $penilaian->id, 'rhk_id' => $this->rhk1->id, 'umpan_balik' => 'Laporan lengkap.']);
        $perilaku = $this->ratingPerilaku(RatingEkspektasi::Sesuai);
        UmpanBalikPerilakuAspek::factory()->for($perilaku)->create(['aspek' => 'kolaboratif', 'umpan_balik' => 'Aktif berkoordinasi']);

        $draf = $this->susun();
        $this->assertSame(LaporanBulanan::STATUS_DRAF, $draf->status);
        $this->assertNull($draf->rhk[0]['umpan_balik_atasan']);
        $this->assertNull($draf->penutup['umpan_balik_perilaku']);
        $this->assertNull($draf->penutup['predikat']);
        $this->assertSame('Laporan lengkap.', $this->susun($this->atasan)->rhk[0]['umpan_balik_atasan'], 'atasan tetap melihat isian draf');

        $penilaian->forceFill(['status' => 'ditetapkan', 'rating_hasil_kerja' => RatingEkspektasi::Sesuai, 'rating_perilaku' => RatingEkspektasi::Sesuai, 'predikat' => 'baik', 'rekomendasi_saat_penetapan' => RatingEkspektasi::Sesuai])->save();

        $final = $this->susun();
        $this->assertSame(LaporanBulanan::STATUS_FINAL, $final->status);
        $this->assertSame('Laporan lengkap.', $final->rhk[0]['umpan_balik_atasan']);
        $this->assertSame('Kolaboratif: Aktif berkoordinasi', $final->penutup['umpan_balik_perilaku']);
        $this->assertSame('Baik', $final->penutup['predikat']);
        $this->assertSame('Sesuai Ekspektasi', $final->penutup['rekomendasi']);
    }

    public function test_teks_salin_apa_adanya_dan_bernomor_untuk_beberapa_rencana_aksi(): void
    {
        \Modules\Penugasan\Models\RencanaAksi::factory()->for($this->rhk1)->untukBulan(2027, 2)->create(['uraian' => 'Menyusun <b>notulen</b>']);
        $this->tugasRa($this->ra1, 'Monev UMKM');

        $salin = $this->susun()->teksSalin();

        $this->assertSame("1. Menyusun laporan monev triwulan\n2. Menyusun <b>notulen</b>", $salin['rhk'][0]['rencana_aksi']);
        $this->assertStringStartsWith("RHK 1\nTersusunnya dokumen evaluasi RKPD", $salin['rhk'][0]['semua']);
        $this->assertArrayHasKey('predikat', $salin['penutup']);
    }

    public function test_halaman_laporan_menampilkan_kolom_dan_tombol_salin(): void
    {
        $this->tugasRa($this->ra1, 'Monev UMKM');

        $this->laporanSaya()
            ->assertOk()
            ->assertSee('Laporan Kinerja Bulanan')
            ->assertSee('Draf')
            ->assertSee('Tersusunnya dokumen evaluasi RKPD')
            ->assertSee('Belum ada realisasi')
            ->assertSee('tombol-salin', false)
            ->assertSee('/bukti/', false)
            ->assertSee('Tampil setelah penilaian ditetapkan.');
    }

    public function test_atasan_dan_pimpinan_melihat_laporan_bawahan_orang_lain_tidak(): void
    {
        $this->actingAs($this->atasan)->get(route('kinerja.laporan.pegawai', [$this->pegawai, 'periode' => '2027-02']))
            ->assertOk()
            ->assertDontSee('tombol-sunting-realisasi', false);
        $this->actingAs($this->buatAtasan('KABAN'))->get(route('kinerja.laporan.pegawai', [$this->pegawai, 'periode' => '2027-02']))->assertOk();
        $this->actingAs($this->buatAtasan())->get(route('kinerja.laporan.pegawai', [$this->pegawai, 'periode' => '2027-02']))->assertForbidden();
    }

    public function test_api_laporan_mengembalikan_teks_salin(): void
    {
        $this->tugasRa($this->ra1, 'Monev UMKM');

        $this->actingAs($this->pegawai, 'sanctum')->getJson('/api/v1/kinerja/laporan?tahun=2027&bulan=2')
            ->assertOk()
            ->assertJsonPath('data.status', 'draf')
            ->assertJsonPath('data.rhk.0.teks_rhk', 'Tersusunnya dokumen evaluasi RKPD')
            ->assertJsonPath('data.teks_salin.rhk.0.realisasi', 'Telah menyelesaikan 1 tugas: (1) Monev UMKM.');

        $this->actingAs($this->buatAtasan(), 'sanctum')->getJson("/api/v1/kinerja/laporan/pegawai/{$this->pegawai->id}?tahun=2027&bulan=2")
            ->assertForbidden()
            ->assertJsonPath('status', false);
    }
}
