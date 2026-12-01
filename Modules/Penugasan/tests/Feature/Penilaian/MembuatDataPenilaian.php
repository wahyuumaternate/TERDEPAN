<?php

namespace Modules\Penugasan\Tests\Feature\Penilaian;

use App\Models\User;
use Carbon\Carbon;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\UmpanBalikPerilaku;
use Modules\Penugasan\Tests\Feature\Kinerja\MembuatPegawaiKinerja;

/**
 * Data bersama test penilaian periodik. Waktu dibekukan 20 Maret 2027 10.00 WIT:
 * Februari 2027 sudah ditutup (batas 5 Maret), Maret 2027 masih berjalan.
 */
trait MembuatDataPenilaian
{
    use MembuatPegawaiKinerja;

    protected User $atasan;

    protected User $pegawai;

    protected function siapkanPenilaian(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 3, 20, 10, 0, 0, 'Asia/Jayapura'));
        config(['penugasan.kinerja.berlaku_mulai' => '2027-01']);

        $this->atasan = $this->buatAtasan();
        $this->pegawai = $this->buatPegawaiAsn($this->atasan);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Tugas Diterima tepat waktu dengan deadline tertentu (WIT).
     */
    protected function tugasDiterima(string $deadline, RatingEkspektasi $kualitas = RatingEkspektasi::Sesuai, array $atribut = []): Penugasan
    {
        return Penugasan::factory()->diterima($kualitas)->create([
            'pegawai_id' => $this->pegawai->id,
            'pemberi_tugas_id' => $this->atasan->id,
            'deadline_terbaru' => Carbon::parse($deadline, 'Asia/Jayapura'),
            'target_value' => null,
            ...$atribut,
        ]);
    }

    protected function tugas(string $deadline, array $atribut = []): Penugasan
    {
        return Penugasan::factory()->proses()->create([
            'pegawai_id' => $this->pegawai->id,
            'pemberi_tugas_id' => $this->atasan->id,
            'deadline_terbaru' => Carbon::parse($deadline, 'Asia/Jayapura'),
            'target_value' => null,
            ...$atribut,
        ]);
    }

    protected function ratingPerilaku(RatingEkspektasi $rating = RatingEkspektasi::Sesuai, int $tahun = 2027, int $bulan = 2): UmpanBalikPerilaku
    {
        return UmpanBalikPerilaku::factory()->untukPeriode($tahun, $bulan)->create([
            'pegawai_id' => $this->pegawai->id,
            'penilai_id' => $this->atasan->id,
            'rating_perilaku' => $rating,
        ]);
    }

    protected function tetapkan(array $data, int $tahun = 2027, int $bulan = 2, ?User $oleh = null)
    {
        return $this->actingAs($oleh ?? $this->atasan)
            ->postJson(route('kinerja.penilaian.tetapkan', [$this->pegawai, $tahun, $bulan]), $data);
    }
}
