<?php

namespace Modules\Penugasan\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Services\PenilaianPeriodikService;
use Modules\Penugasan\Services\PeriodeKinerja;

/**
 * Hitung ulang rekap & rekomendasi satu pegawai untuk satu periode (PRD FR-6.3). Unik per
 * pegawai-periode sehingga beberapa perubahan beruntun cukup dihitung sekali.
 */
class HitungRekapPegawaiJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 600;

    public function __construct(public int $pegawaiId, public int $tahun, public int $bulan) {}

    /**
     * Jadwalkan hitung ulang untuk periode deadline tugas (dipanggil setelah submit/verifikasi).
     */
    public static function untukPenugasan(Penugasan $penugasan): void
    {
        if ($penugasan->deadline_terbaru === null) {
            return;
        }

        $periode = app(PeriodeKinerja::class)->periodeDari($penugasan->deadline_terbaru);

        static::dispatch($penugasan->pegawai_id, $periode['tahun'], $periode['bulan']);
    }

    public function uniqueId(): string
    {
        return "{$this->pegawaiId}-{$this->tahun}-{$this->bulan}";
    }

    public function handle(PenilaianPeriodikService $service, PeriodeKinerja $periode): void
    {
        $pegawai = User::query()->with('profile')->find($this->pegawaiId);

        if ($pegawai === null || ! $service->dinilai($pegawai) || ! $periode->berlakuModelBaru($this->tahun, $this->bulan)) {
            return;
        }

        $service->hitungUlang($pegawai, $this->tahun, $this->bulan);
    }
}
