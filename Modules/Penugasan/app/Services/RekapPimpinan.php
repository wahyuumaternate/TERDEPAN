<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Penugasan\Enums\Predikat;
use Modules\Penugasan\Models\PenilaianPeriodik;

/**
 * Rekap pimpinan per bulan (PRD FR-6.11): sebaran predikat per bidang, ketepatan penetapan
 * sebelum batas penutupan, dan sebaran kualitas per pejabat penilai (mitigasi PRD §13.3).
 */
class RekapPimpinan
{
    public function __construct(
        private readonly PenilaianPeriodikService $penilaian,
        private readonly PeriodeKinerja $periode,
    ) {}

    /**
     * @return array{per_bidang: Collection<int, array<string, mixed>>, per_penilai: Collection<int, array<string, mixed>>, batas_penutupan: \Carbon\CarbonImmutable}
     */
    public function susun(int $tahun, int $bulan, ?int $bidangId = null): array
    {
        $pegawai = $this->penilaian->queryPegawaiDinilai()
            ->with('profile.bidang:id,nama')
            ->when($bidangId !== null, fn ($query) => $query->whereHas('profile', fn ($profile) => $profile->where('bidang_id', $bidangId)))
            ->get(['id', 'nama']);

        $penilaian = PenilaianPeriodik::query()
            ->with('penilai:id,nama')
            ->whereIn('pegawai_id', $pegawai->pluck('id'))
            ->untukPeriode($tahun, $bulan)
            ->get()
            ->keyBy('pegawai_id');

        $batas = $this->periode->batasPenutupan($tahun, $bulan);

        $perBidang = $pegawai
            ->groupBy(fn (User $item): string => $item->profile?->bidang?->nama ?? 'Tanpa bidang')
            ->map(function (Collection $anggota, string $namaBidang) use ($penilaian, $batas): array {
                $baris = $anggota->map(fn (User $item): ?PenilaianPeriodik => $penilaian->get($item->id))->filter();
                $ditetapkan = $baris->filter(fn (PenilaianPeriodik $item): bool => $item->sudahDitetapkan());

                return [
                    'bidang' => $namaBidang,
                    'jumlah_pegawai' => $anggota->count(),
                    'predikat' => collect(Predikat::cases())->mapWithKeys(fn (Predikat $predikat): array => [
                        $predikat->value => $ditetapkan->where('predikat', $predikat)->count(),
                    ])->all(),
                    'belum_ditetapkan' => $anggota->count() - $ditetapkan->count(),
                    'ditetapkan_tepat_waktu' => $ditetapkan->filter(fn (PenilaianPeriodik $item): bool => $item->ditetapkan_at?->lessThanOrEqualTo($batas) ?? false)->count(),
                ];
            })
            ->sortKeys()
            ->values();

        $perPenilai = $penilaian
            ->filter(fn (PenilaianPeriodik $item): bool => $item->penilai !== null)
            ->groupBy('penilai_id')
            ->map(fn (Collection $baris): array => [
                'penilai' => $baris->first()->penilai->nama,
                'jumlah_pegawai' => $baris->count(),
                'kualitas_di_atas' => $baris->sum('jumlah_kualitas_di_atas'),
                'kualitas_sesuai' => $baris->sum('jumlah_kualitas_sesuai'),
                'kualitas_di_bawah' => $baris->sum('jumlah_kualitas_di_bawah'),
                'rating_berbeda_dari_rekomendasi' => $baris->filter(fn (PenilaianPeriodik $item): bool => $item->sudahDitetapkan() && $item->alasan_penyesuaian !== null)->count(),
            ])
            ->sortBy('penilai')
            ->values();

        return ['per_bidang' => $perBidang, 'per_penilai' => $perPenilai, 'batas_penutupan' => $batas];
    }
}
