<?php

namespace Modules\Penugasan\Tests\Feature\Penilaian;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Enums\Predikat;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\JejakAudit;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\UmpanBalikRhk;
use Tests\TestCase;

class TetapkanPenilaianTest extends TestCase
{
    use MembuatDataPenilaian, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPenilaian();
        $this->tugasDiterima('2027-02-10');
    }

    public function test_menetapkan_sesuai_rekomendasi_menghitung_predikat_dan_jejak_audit(): void
    {
        $this->ratingPerilaku(RatingEkspektasi::DiAtas);

        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $penilaian = PenilaianPeriodik::query()->sole();
        $this->assertSame(PenilaianPeriodik::STATUS_DITETAPKAN, $penilaian->status);
        $this->assertSame(RatingEkspektasi::Sesuai, $penilaian->rating_hasil_kerja);
        $this->assertSame(RatingEkspektasi::DiAtas, $penilaian->rating_perilaku);
        $this->assertSame(Predikat::Baik, $penilaian->predikat);
        $this->assertSame($this->atasan->id, $penilaian->penilai_id);
        $this->assertTrue($penilaian->is_uji_coba);
        $this->assertNull($penilaian->alasan_penyesuaian);

        $jejak = JejakAudit::query()->where('auditable_id', $penilaian->id)->sole();
        $this->assertSame('tetapkan_penilaian', $jejak->aksi);
        $this->assertSame('baik', $jejak->nilai_baru['predikat']);
    }

    public function test_tanpa_rating_perilaku_ditolak(): void
    {
        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rating_perilaku');

        $this->assertFalse((bool) PenilaianPeriodik::query()->first()?->sudahDitetapkan());
    }

    public function test_rating_berbeda_dari_rekomendasi_wajib_alasan(): void
    {
        $this->ratingPerilaku();

        $this->tetapkan(['rating_hasil_kerja' => 'di_atas_ekspektasi'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('alasan_penyesuaian');

        $this->tetapkan(['rating_hasil_kerja' => 'di_atas_ekspektasi', 'alasan_penyesuaian' => 'Menangani tugas mendesak di luar rencana.'])
            ->assertOk();

        $penilaian = PenilaianPeriodik::query()->sole();
        $this->assertSame(RatingEkspektasi::Sesuai, $penilaian->rekomendasi_rating_hasil_kerja);
        $this->assertSame(RatingEkspektasi::DiAtas, $penilaian->rating_hasil_kerja);
        $this->assertSame('Menangani tugas mendesak di luar rencana.', $penilaian->alasan_penyesuaian);
    }

    public function test_ubah_penetapan_tercatat_nilai_lama_dan_baru(): void
    {
        $this->ratingPerilaku();
        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi'])->assertOk();

        $this->tetapkan(['rating_hasil_kerja' => 'di_bawah_ekspektasi', 'alasan_penyesuaian' => 'Banyak keluhan mitra.'])->assertOk();

        $jejak = JejakAudit::query()->where('aksi', 'ubah_penetapan')->sole();
        $this->assertSame('sesuai_ekspektasi', $jejak->nilai_lama['rating_hasil_kerja']);
        $this->assertSame('butuh_perbaikan', $jejak->nilai_baru['predikat']);
    }

    public function test_umpan_balik_rhk_ikut_tersimpan_dan_rhk_asing_ditolak(): void
    {
        $this->ratingPerilaku();
        $rhk = $this->buatSkpLengkap($this->pegawai, 2027)->rhk()->first();
        $rhkAsing = $this->buatSkpLengkap($this->buatPegawaiAsn($this->atasan), 2027)->rhk()->first();

        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi', 'umpan_balik_rhk' => [$rhkAsing->id => 'Bukan milik pegawai']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('umpan_balik_rhk');

        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi', 'umpan_balik_rhk' => [$rhk->id => 'Dokumen RKPD tersusun rapi.']])->assertOk();
        $this->assertSame('Dokumen RKPD tersusun rapi.', UmpanBalikRhk::query()->sole()->umpan_balik);

        $this->actingAs($this->atasan)->putJson(route('kinerja.penilaian.umpan-balik-rhk', [$this->pegawai, 2027, 2]), [
            'umpan_balik_rhk' => [$rhk->id => ''],
        ])->assertOk();
        $this->assertSame(0, UmpanBalikRhk::query()->count());
    }

    public function test_bukan_atasan_langsung_ditolak(): void
    {
        $this->ratingPerilaku();
        $kaban = $this->buatAtasan('KABAN');
        $pemberiTugasLain = $this->buatAtasan();
        $this->tugasDiterima('2027-02-11', RatingEkspektasi::Sesuai, ['pemberi_tugas_id' => $pemberiTugasLain->id]);

        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi'], oleh: $kaban)->assertForbidden();
        $this->tetapkan(['rating_hasil_kerja' => 'tidak_valid'], oleh: $pemberiTugasLain)->assertForbidden();
        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi'], oleh: $this->pegawai)->assertForbidden();
    }

    public function test_bulan_mendatang_dan_rating_tidak_dikenal_ditolak(): void
    {
        $this->ratingPerilaku(bulan: 4);

        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi'], 2027, 4)->assertUnprocessable()->assertJsonValidationErrors('bulan');
        $this->tetapkan(['rating_hasil_kerja' => 'luar_biasa'])->assertUnprocessable()->assertJsonValidationErrors('rating_hasil_kerja');
    }

    public function test_ubah_rating_perilaku_setelah_penetapan_memperbarui_predikat(): void
    {
        $this->ratingPerilaku();
        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi'])->assertOk();

        $this->actingAs($this->atasan)->putJson(route('kinerja.penilaian.perilaku.update', [$this->pegawai, 2027, 2]), [
            'rating_perilaku' => 'di_bawah_ekspektasi',
            'aspek' => ['loyal' => 'Membocorkan dokumen rapat.'],
        ])->assertOk();

        $penilaian = PenilaianPeriodik::query()->sole();
        $this->assertSame(RatingEkspektasi::DiBawah, $penilaian->rating_perilaku);
        $this->assertSame(Predikat::Kurang, $penilaian->predikat);
        $this->assertTrue(JejakAudit::query()->where('aksi', 'ubah_rating_perilaku')->exists());

        $this->actingAs($this->atasan)->putJson(route('kinerja.penilaian.perilaku.update', [$this->pegawai, 2027, 2]), [
            'aspek' => ['loyal' => 'x'],
        ])->assertUnprocessable()->assertJsonValidationErrors('rating_perilaku');
    }
}
