<?php

namespace Modules\Penugasan\Console\Commands;

use Illuminate\Console\Command;
use Modules\Penugasan\Jobs\HitungRekapPegawaiJob;
use Modules\Penugasan\Services\PenilaianPeriodikService;
use Modules\Penugasan\Services\PeriodeKinerja;

/**
 * PRD FR-6.3: hitung ulang rekap & rekomendasi setiap hari untuk periode berjalan dan
 * periode sebelumnya yang belum ditutup, satu job per pegawai.
 */
class HitungRekapKinerja extends Command
{
    protected $signature = 'kinerja:hitung-rekap {--tahun= : Tahun periode tertentu} {--bulan= : Bulan periode tertentu (1-12)}';

    protected $description = 'Hitung ulang rekap kinerja bulanan dan rekomendasi rating semua pegawai ASN';

    public function handle(PenilaianPeriodikService $service, PeriodeKinerja $periode): int
    {
        $daftarPeriode = $this->periodeDihitung($periode);
        $jumlah = 0;

        $service->queryPegawaiDinilai()->select('id')->chunkById(200, function ($daftarPegawai) use ($daftarPeriode, &$jumlah): void {
            foreach ($daftarPegawai as $pegawai) {
                foreach ($daftarPeriode as [$tahun, $bulan]) {
                    HitungRekapPegawaiJob::dispatch($pegawai->id, $tahun, $bulan);
                    $jumlah++;
                }
            }
        });

        $this->info("{$jumlah} hitung ulang rekap dijadwalkan untuk ".collect($daftarPeriode)->map(fn (array $p): string => sprintf('%d-%02d', ...$p))->implode(', ').'.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{0: int, 1: int}>
     */
    private function periodeDihitung(PeriodeKinerja $periode): array
    {
        if ($this->option('tahun') && $this->option('bulan')) {
            return [[(int) $this->option('tahun'), (int) $this->option('bulan')]];
        }

        $sekarang = now();
        $lalu = $sekarang->copy()->startOfMonth()->subMonthNoOverflow();

        return collect([[$sekarang->year, $sekarang->month], [$lalu->year, $lalu->month]])
            ->filter(fn (array $p): bool => $periode->berlakuModelBaru(...$p) && ! $periode->sudahDitutup(...$p))
            ->values()
            ->all();
    }
}
