<?php

namespace Modules\Penugasan\Services;

use Carbon\CarbonInterface;

/**
 * BR-2: Tepat Waktu bila pengajuan Selesai <= deadline terbaru, dibandingkan sampai detik.
 * Lama keterlambatan dicatat dalam menit; hari terlambat = ceil(selisih / 24 jam).
 *
 * persentase() adalah aturan potongan lama (tabel 2.B) yang masih dipakai alur nilai
 * sampai E4 menggantinya dengan verifikasi.
 */
class HitungKeterlambatan
{
    public function tepatWaktu(CarbonInterface $deadline, CarbonInterface $diajukan): bool
    {
        return $diajukan->lessThanOrEqualTo($deadline);
    }

    public function detikTerlambat(CarbonInterface $deadline, CarbonInterface $diajukan): int
    {
        return $this->tepatWaktu($deadline, $diajukan) ? 0 : (int) $deadline->diffInSeconds($diajukan, true);
    }

    /**
     * Pembulatan ke atas: terlambat 1 detik dihitung 1 menit.
     */
    public function menitTerlambat(CarbonInterface $deadline, CarbonInterface $diajukan): int
    {
        return (int) ceil($this->detikTerlambat($deadline, $diajukan) / 60);
    }

    public function hariTerlambat(CarbonInterface $deadline, CarbonInterface $diajukan): int
    {
        return (int) ceil($this->detikTerlambat($deadline, $diajukan) / 86400);
    }

    public function persentase(CarbonInterface $deadlineTerbaru, CarbonInterface $tanggalDiselesaikan): int
    {
        $hari = (int) $deadlineTerbaru->copy()->startOfDay()->diffInDays($tanggalDiselesaikan->copy()->startOfDay(), false);

        return match (true) {
            $hari <= 0 => 0,
            $hari <= 3 => 5,
            $hari <= 7 => 10,
            $hari <= 14 => 15,
            default => 20,
        };
    }
}
