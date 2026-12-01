<?php

namespace Modules\Penugasan\Tests\Feature\Penilaian;

use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Enums\KetepatanWaktu;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\Verifikasi;
use Modules\Penugasan\Services\PenilaianPeriodikService;
use Modules\Penugasan\Services\RekapKinerjaBulanan;
use Tests\TestCase;

class RekapKinerjaBulananTest extends TestCase
{
    use MembuatDataPenilaian, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPenilaian();
    }

    private function hitung(int $bulan = 2): array
    {
        return app(RekapKinerjaBulanan::class)->hitung($this->pegawai, 2027, $bulan);
    }

    public function test_periode_mengikuti_bulan_deadline_dalam_wit(): void
    {
        $this->tugasDiterima('2027-01-31 23:59:59');
        $this->tugasDiterima('2027-02-01 00:00:00');

        $this->assertSame(1, $this->hitung(1)['jumlah_tugas']);
        $this->assertSame(1, $this->hitung(2)['jumlah_tugas']);
    }

    public function test_tugas_pending_dan_ditolak_tidak_dihitung(): void
    {
        $this->tugasDiterima('2027-02-10');
        $this->tugas('2027-02-11', ['status' => Penugasan::STATUS_PENDING]);
        $this->tugas('2027-02-12', ['status' => Penugasan::STATUS_DITOLAK]);
        Penugasan::factory()->mandiri($this->atasan)->create(['pegawai_id' => $this->pegawai->id, 'deadline_terbaru' => '2027-02-13 23:59:59']);

        $this->assertSame(1, $this->hitung()['jumlah_tugas']);
    }

    public function test_ketepatan_waktu_dan_tugas_lewat_deadline_belum_selesai(): void
    {
        $this->tugasDiterima('2027-03-02');
        $this->tugasDiterima('2027-03-03', RatingEkspektasi::Sesuai, ['ketepatan_waktu' => KetepatanWaktu::Terlambat]);
        $this->tugas('2027-03-10');
        $this->tugas('2027-03-25');

        $rekap = $this->hitung(3);

        $this->assertSame(4, $rekap['jumlah_tugas']);
        $this->assertSame(1, $rekap['jumlah_tepat_waktu']);
        $this->assertSame(2, $rekap['jumlah_terlambat'], 'tugas 25 Maret belum jatuh tempo, jadi tidak terlambat');
        $this->assertEqualsWithDelta(33.33, $rekap['persentase_tepat_waktu'], 0.01);
        $this->assertFalse($rekap['periode_ditutup']);
    }

    public function test_kualitas_kuantitas_revisi_dan_ditolak(): void
    {
        $this->tugasDiterima('2027-02-03', RatingEkspektasi::DiAtas);
        $direvisi = $this->tugasDiterima('2027-02-04', RatingEkspektasi::Sesuai, ['kuantitas_tercapai' => false]);
        Penugasan::factory()->tidakDiterima()->create([
            'pegawai_id' => $this->pegawai->id, 'deadline_terbaru' => '2027-02-05 23:59:59', 'ketepatan_waktu' => KetepatanWaktu::TepatWaktu,
        ]);
        Verifikasi::factory()->revisi()->count(2)->create(['penugasan_id' => $direvisi->id]);

        $rekap = $this->hitung();

        $this->assertSame(3, $rekap['jumlah_terverifikasi']);
        $this->assertSame(1, $rekap['jumlah_kuantitas_tercapai']);
        $this->assertSame([1, 1, 1], [$rekap['jumlah_kualitas_di_atas'], $rekap['jumlah_kualitas_sesuai'], $rekap['jumlah_kualitas_di_bawah']]);
        $this->assertSame(2, $rekap['jumlah_revisi']);
        $this->assertSame(1, $rekap['jumlah_ditolak']);
    }

    public function test_rencana_aksi_tanpa_tugas_diterima(): void
    {
        $skp = $this->buatSkpLengkap($this->pegawai, 2027);
        $terealisasi = $this->buatRencanaAksi($skp, 2);
        $this->buatRencanaAksi($skp, 2);
        $this->tugasDiterima('2027-02-10', RatingEkspektasi::Sesuai, ['rencana_aksi_id' => $terealisasi->id]);

        $rekap = $this->hitung();

        $this->assertSame(2, $rekap['jumlah_rencana_aksi']);
        $this->assertSame(1, $rekap['jumlah_rencana_aksi_tanpa_realisasi']);
    }

    public function test_periode_sebelum_berlaku_mulai_diabaikan(): void
    {
        config(['penugasan.kinerja.berlaku_mulai' => '2027-03']);
        $this->tugasDiterima('2027-02-10');

        $rekap = $this->hitung();
        $this->assertSame(0, $rekap['jumlah_tugas']);
        $this->assertTrue($rekap['sebelum_berlaku']);
        $this->assertStringContainsString('sebelum model penilaian baru', app(\Modules\Penugasan\Services\RekomendasiRatingHasilKerja::class)->jelaskan($rekap)['alasan'][0]);
    }

    public function test_pegawai_kontrak_tidak_direkap(): void
    {
        $kontrak = UserProfile::factory()->kontrak()->atasan($this->atasan)->create()->user;
        $service = app(PenilaianPeriodikService::class);

        $this->assertFalse($service->dinilai($kontrak));
        $this->assertFalse($service->queryPegawaiDinilai()->whereKey($kontrak->id)->exists());
        $this->assertTrue($service->queryPegawaiDinilai()->whereKey($this->pegawai->id)->exists());
    }

    public function test_hitung_ulang_menyimpan_rekap_dan_rekomendasi_tanpa_mengubah_rating(): void
    {
        foreach (['2027-02-03', '2027-02-04', '2027-02-05'] as $tanggal) {
            $this->tugasDiterima($tanggal, RatingEkspektasi::DiAtas);
        }
        $service = app(PenilaianPeriodikService::class);

        $penilaian = $service->hitungUlang($this->pegawai, 2027, 2);

        $this->assertSame(RatingEkspektasi::DiAtas, $penilaian->rekomendasi_rating_hasil_kerja);
        $this->assertFalse($penilaian->rekomendasi_sementara);
        $this->assertSame($this->atasan->id, $penilaian->penilai_id);

        $penilaian->forceFill(['rating_hasil_kerja' => RatingEkspektasi::Sesuai, 'status' => 'ditetapkan', 'rekomendasi_saat_penetapan' => RatingEkspektasi::DiAtas])->save();
        $this->tugas('2027-02-06');
        $penilaian = $service->hitungUlang($this->pegawai, 2027, 2);

        $this->assertSame(RatingEkspektasi::Sesuai, $penilaian->rating_hasil_kerja);
        $this->assertSame(RatingEkspektasi::DiBawah, $penilaian->rekomendasi_rating_hasil_kerja);
        $this->assertTrue($penilaian->rekomendasiBerubahSetelahPenetapan());
    }
}
