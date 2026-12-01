<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use Modules\Penugasan\Models\PenilaianPeriodik;

/**
 * Aturan periode penilaian bulanan (PRD BR-1, FR-1.6), selalu dalam zona waktu
 * aplikasi (WIT):
 * - tugas masuk periode berdasarkan bulan deadline terbarunya;
 * - periode bulan N ditutup pada tanggal penutupan bulan N+1 pukul 23:59:59;
 * - rencana aksi bulan N bisa diisi sampai tanggal batas di bulan N pukul 23:59:59.
 */
class PeriodeKinerja
{
    /**
     * @return array{tahun: int, bulan: int}
     */
    public function periodeDari(DateTimeInterface $deadline): array
    {
        $deadlineWit = CarbonImmutable::instance($deadline)->setTimezone(config('app.timezone'));

        return ['tahun' => $deadlineWit->year, 'bulan' => $deadlineWit->month];
    }

    /**
     * Rentang waktu periode: dari awal tanggal 1 sampai akhir hari terakhir bulan.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function rentang(int $tahun, int $bulan): array
    {
        $awal = $this->awalBulan($tahun, $bulan);

        return [$awal, $awal->endOfMonth()];
    }

    public function batasPenutupan(int $tahun, int $bulan): CarbonImmutable
    {
        return $this->awalBulan($tahun, $bulan)
            ->addMonthNoOverflow()
            ->setDay((int) config('penugasan.kinerja.tanggal_penutupan'))
            ->endOfDay()
            ->startOfSecond();
    }

    public function sudahDitutup(int $tahun, int $bulan, ?DateTimeInterface $sekarang = null): bool
    {
        $sekarang = CarbonImmutable::instance($sekarang ?? now());

        return $sekarang->greaterThanOrEqualTo($this->batasPenutupan($tahun, $bulan)->addSecond());
    }

    public function batasIsiRencanaAksi(int $tahun, int $bulan): CarbonImmutable
    {
        return $this->awalBulan($tahun, $bulan)
            ->setDay((int) config('penugasan.kinerja.batas_isi_rencana_aksi'))
            ->endOfDay()
            ->startOfSecond();
    }

    /**
     * Periode yang dinilai dengan model kinerja baru (mulai `berlaku_mulai`, PRD K-11).
     */
    public function berlakuModelBaru(int $tahun, int $bulan): bool
    {
        [$tahunMulai, $bulanMulai] = array_map('intval', explode('-', (string) config('penugasan.kinerja.berlaku_mulai')));

        return ($tahun * 12 + $bulan) >= ($tahunMulai * 12 + $bulanMulai);
    }

    /**
     * Periode yang lazim dibuka: bulan lalu selama masa penutupan (sampai tanggal penutupan),
     * selain itu bulan berjalan.
     *
     * @return array{0: int, 1: int}
     */
    public function periodeBawaan(?DateTimeInterface $sekarang = null): array
    {
        $sekarang = CarbonImmutable::instance($sekarang ?? now())->setTimezone(config('app.timezone'));
        $periode = $sekarang->day <= (int) config('penugasan.kinerja.tanggal_penutupan')
            ? $sekarang->startOfMonth()->subMonthNoOverflow()
            : $sekarang;

        return [$periode->year, $periode->month];
    }

    /**
     * Periode penilaian pegawai sudah dikunci (BR-10): tugas, verifikasi, umpan balik, dan
     * penetapan pada periode itu tidak bisa diubah sampai Admin membuka kunci.
     */
    public function terkunciUntuk(User|int $pegawai, int $tahun, int $bulan): bool
    {
        return PenilaianPeriodik::query()
            ->where('pegawai_id', $pegawai instanceof User ? $pegawai->id : $pegawai)
            ->untukPeriode($tahun, $bulan)
            ->where('status', PenilaianPeriodik::STATUS_DIKUNCI)
            ->exists();
    }

    private function awalBulan(int $tahun, int $bulan): CarbonImmutable
    {
        if ($bulan < 1 || $bulan > 12) {
            throw new InvalidArgumentException("Bulan harus 1–12, diberikan {$bulan}.");
        }

        return CarbonImmutable::create($tahun, $bulan, 1, 0, 0, 0, config('app.timezone'));
    }
}
