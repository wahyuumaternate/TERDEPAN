<?php

namespace Modules\Penugasan\Tests\Unit;

use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Services\RekomendasiRatingHasilKerja;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RekomendasiRatingHasilKerjaTest extends TestCase
{
    /**
     * Rekap dasar: 4 tugas, semua tepat waktu & terverifikasi Sesuai, periode sudah ditutup.
     *
     * @return array<string, mixed>
     */
    private static function rekap(array $timpa = []): array
    {
        return array_merge([
            'jumlah_tugas' => 4,
            'jumlah_tepat_waktu' => 4,
            'jumlah_terlambat' => 0,
            'jumlah_terverifikasi' => 4,
            'jumlah_kuantitas_tercapai' => 4,
            'jumlah_kualitas_di_atas' => 0,
            'jumlah_kualitas_sesuai' => 4,
            'jumlah_kualitas_di_bawah' => 0,
            'jumlah_revisi' => 0,
            'jumlah_ditolak' => 0,
            'jumlah_rencana_aksi' => 2,
            'jumlah_rencana_aksi_tanpa_realisasi' => 0,
            'persentase_tepat_waktu' => 100.0,
            'periode_ditutup' => true,
        ], $timpa);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: ?RatingEkspektasi}>
     */
    public static function kasus(): array
    {
        $diAtas = ['jumlah_kualitas_di_atas' => 2, 'jumlah_kualitas_sesuai' => 2];

        return [
            'tepat waktu 80% → Sesuai' => [self::rekap(['persentase_tepat_waktu' => 80.0]), RatingEkspektasi::Sesuai],
            'tepat waktu 79,99% → Di Bawah' => [self::rekap(['persentase_tepat_waktu' => 79.99]), RatingEkspektasi::DiBawah],
            'kualitas Di Bawah 20% → Sesuai' => [self::rekap(['jumlah_tugas' => 5, 'jumlah_terverifikasi' => 5, 'jumlah_kualitas_di_bawah' => 1, 'jumlah_kualitas_sesuai' => 4]), RatingEkspektasi::Sesuai],
            'kualitas Di Bawah 21% → Di Bawah' => [self::rekap(['jumlah_tugas' => 100, 'jumlah_terverifikasi' => 100, 'jumlah_kualitas_di_bawah' => 21, 'jumlah_kualitas_sesuai' => 79]), RatingEkspektasi::DiBawah],
            'syarat Di Atas lengkap → Di Atas' => [self::rekap($diAtas), RatingEkspektasi::DiAtas],
            'Di Atas dengan 2 tugas → Sesuai' => [self::rekap(['jumlah_tugas' => 2, 'jumlah_terverifikasi' => 2, 'jumlah_kuantitas_tercapai' => 2, 'jumlah_kualitas_di_atas' => 2, 'jumlah_kualitas_sesuai' => 0]), RatingEkspektasi::Sesuai],
            'Di Atas dengan satu kuantitas tidak tercapai → Sesuai' => [self::rekap([...$diAtas, 'jumlah_kuantitas_tercapai' => 3]), RatingEkspektasi::Sesuai],
            'Di Atas tetapi ada satu terlambat → Sesuai' => [self::rekap([...$diAtas, 'persentase_tepat_waktu' => 90.0]), RatingEkspektasi::Sesuai],
            'tanpa tugas → tidak ada data' => [self::rekap(['jumlah_tugas' => 0, 'jumlah_terverifikasi' => 0, 'persentase_tepat_waktu' => null]), null],
            'rencana aksi tanpa realisasi setelah penutupan → Di Bawah' => [self::rekap(['jumlah_rencana_aksi_tanpa_realisasi' => 1]), RatingEkspektasi::DiBawah],
            'rencana aksi tanpa realisasi sebelum penutupan → Sesuai (sementara)' => [self::rekap(['jumlah_rencana_aksi_tanpa_realisasi' => 1, 'periode_ditutup' => false]), RatingEkspektasi::Sesuai],
            'Di Atas sebelum penutupan meski rencana aksi belum terealisasi' => [self::rekap([...$diAtas, 'jumlah_rencana_aksi_tanpa_realisasi' => 1, 'periode_ditutup' => false]), RatingEkspektasi::DiAtas],
            'belum ada tugas jatuh tempo yang terukur → Sesuai' => [self::rekap(['jumlah_tepat_waktu' => 0, 'jumlah_terverifikasi' => 0, 'jumlah_kuantitas_tercapai' => 0, 'jumlah_kualitas_sesuai' => 0, 'persentase_tepat_waktu' => null, 'periode_ditutup' => false]), RatingEkspektasi::Sesuai],
        ];
    }

    #[DataProvider('kasus')]
    public function test_rekomendasi_sesuai_aturan_br5(array $rekap, ?RatingEkspektasi $harapan): void
    {
        $this->assertSame($harapan, (new RekomendasiRatingHasilKerja)->tentukan($rekap));
    }

    public function test_ambang_dapat_diubah_lewat_config(): void
    {
        config(['penugasan.kinerja.rekomendasi.ambang_tepat_waktu_min' => 90]);

        $this->assertSame(RatingEkspektasi::DiBawah, (new RekomendasiRatingHasilKerja)->tentukan(self::rekap(['persentase_tepat_waktu' => 85.0])));
    }

    public function test_penjelasan_menyebut_aturan_yang_terpenuhi(): void
    {
        $hasil = (new RekomendasiRatingHasilKerja)->jelaskan(self::rekap(['persentase_tepat_waktu' => 75.0]));

        $this->assertSame(['Ketepatan waktu 75% < 80%'], $hasil['alasan']);
        $this->assertFalse($hasil['sementara']);
    }
}
