<?php

namespace Modules\Penugasan\Console\Commands;

use Illuminate\Console\Command;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Services\PenilaianPeriodikService;
use Modules\Penugasan\Services\PeriodeKinerja;

/**
 * PRD BR-10: kunci periode yang batas penutupannya sudah lewat. Selain bulan lalu, periode
 * lebih lama yang masih punya penilaian terbuka (bukan karena dibuka Admin) ikut dikunci.
 */
class KunciPeriodeKinerja extends Command
{
    protected $signature = 'kinerja:kunci-periode';

    protected $description = 'Kunci penilaian periodik untuk periode yang sudah melewati batas penutupan';

    public function handle(PenilaianPeriodikService $service, PeriodeKinerja $periode): int
    {
        $lalu = now()->startOfMonth()->subMonthNoOverflow();

        $daftarPeriode = PenilaianPeriodik::query()
            ->where('status', '!=', PenilaianPeriodik::STATUS_DIKUNCI)
            ->whereNull('kunci_dibuka_at')
            ->distinct()
            ->get(['tahun', 'bulan'])
            ->map(fn (PenilaianPeriodik $p): array => [$p->tahun, $p->bulan])
            ->push([$lalu->year, $lalu->month])
            ->unique(fn (array $p): string => implode('-', $p))
            ->filter(fn (array $p): bool => $periode->berlakuModelBaru(...$p) && $periode->sudahDitutup(...$p));

        foreach ($daftarPeriode as [$tahun, $bulan]) {
            $jumlah = $service->kunci($tahun, $bulan);
            $this->info(sprintf('Periode %d-%02d: %d penilaian dikunci.', $tahun, $bulan, $jumlah));
        }

        if ($daftarPeriode->isEmpty()) {
            $this->info('Tidak ada periode yang perlu dikunci.');
        }

        return self::SUCCESS;
    }
}
