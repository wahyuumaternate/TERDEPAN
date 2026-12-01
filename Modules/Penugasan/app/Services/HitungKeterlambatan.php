<?php

namespace Modules\Penugasan\Services;

use Carbon\CarbonInterface;

/**
 * BR-2: Tepat Waktu bila pengajuan Selesai <= deadline terbaru, dibandingkan sampai detik.
 * Lama keterlambatan dicatat dalam menit; hari terlambat = ceil(selisih / 24 jam).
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
}
