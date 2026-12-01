<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Penugasan\Enums\HasilVerifikasi;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;

/**
 * Isi halaman penilaian seorang pegawai untuk satu bulan (PRD FR-6.1–6.5, FR-4.9): rekap,
 * rekomendasi beserta alasannya, tugas per RHK lengkap dengan verifikasi (termasuk dari
 * pemberi tugas lain), umpan balik per RHK, dan umpan balik perilaku (E5).
 */
class DetailPenilaianPeriodik
{
    public const KUNCI_TANPA_RHK = 'lain';

    public function __construct(
        private readonly PenilaianPeriodikService $penilaianService,
        private readonly RekapKinerjaBulanan $rekap,
        private readonly UmpanBalikPerilakuService $umpanBalikPerilaku,
        private readonly PeriodeKinerja $periode,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function susun(PenilaianPeriodik $penilaian): array
    {
        $penilaian->loadMissing(['pegawai.profile.jabatan:id,nama', 'penilai:id,nama', 'umpanBalikRhk']);
        $pegawai = $penilaian->pegawai;

        $rhk = Rhk::query()
            ->whereHas('skp', fn (Builder $skp) => $skp->where('pegawai_id', $pegawai->id)->where('tahun', $penilaian->tahun)->aktif())
            ->orderByDesc('jenis')
            ->orderBy('urutan')
            ->get();

        $tugas = $this->rekap->queryTugas($pegawai, $penilaian->tahun, $penilaian->bulan)
            ->with([
                'pemberiTugas:id,nama',
                'rencanaAksi:id,rhk_id,uraian',
                'verifikasi' => fn ($query) => $query->limit(1),
            ])
            ->withCount(['verifikasi as jumlah_revisi' => fn ($query) => $query->where('hasil', HasilVerifikasi::Revisi)])
            ->orderBy('deadline_terbaru')
            ->get();

        return [
            'penilaian' => $penilaian,
            'pegawai' => $pegawai,
            'rekomendasi' => $this->penilaianService->penjelasanRekomendasi($penilaian),
            'batas_penutupan' => $this->periode->batasPenutupan($penilaian->tahun, $penilaian->bulan),
            'rhk' => $rhk,
            'tugas_per_rhk' => $tugas->groupBy(fn (Penugasan $item): string => $item->rencanaAksi?->rhk_id ?? self::KUNCI_TANPA_RHK),
            'umpan_balik_rhk' => $penilaian->umpanBalikRhk->pluck('umpan_balik', 'rhk_id'),
            'perilaku' => $this->umpanBalikPerilaku->susun($pegawai, $penilaian->tahun, $penilaian->bulan),
            'skp_ada' => Skp::query()->where('pegawai_id', $pegawai->id)->where('tahun', $penilaian->tahun)->aktif()->exists(),
        ];
    }

    /**
     * Bentuk JSON untuk API (E9).
     *
     * @param  array<string, mixed>  $detail  hasil susun()
     * @return array<string, mixed>
     */
    public function keArray(array $detail, User $penonton): array
    {
        /** @var PenilaianPeriodik $penilaian */
        $penilaian = $detail['penilaian'];
        /** @var Collection<string, Collection<int, Penugasan>> $tugasPerRhk */
        $tugasPerRhk = $detail['tugas_per_rhk'];

        $petaTugas = fn (Penugasan $tugas): array => [
            'id' => $tugas->id,
            'nama_tugas' => $tugas->nama_tugas,
            'status' => $tugas->status,
            'status_label' => $tugas->statusLabel(),
            'deadline' => $tugas->deadline_terbaru?->toIso8601String(),
            'pemberi_tugas' => $tugas->pemberiTugas ? ['id' => $tugas->pemberiTugas->id, 'nama' => $tugas->pemberiTugas->nama] : null,
            'diberikan_penilai' => $tugas->pemberi_tugas_id === $penilaian->penilai_id,
            'ketepatan_waktu' => $tugas->ketepatan_waktu?->value,
            'kualitas' => $tugas->kualitas?->value,
            'kuantitas_tercapai' => $tugas->kuantitas_tercapai,
            'jumlah_revisi' => $tugas->jumlah_revisi,
            'verifikasi_terakhir' => $tugas->verifikasi->first()?->only(['hasil', 'kualitas', 'catatan', 'created_at']),
        ];

        return [
            'pegawai' => ['id' => $detail['pegawai']->id, 'nama' => $detail['pegawai']->nama],
            'penilaian' => $penilaian->exists ? $penilaian->makeHidden(['umpanBalikRhk', 'pegawai'])->toArray() : null,
            'status' => $penilaian->status,
            'rekomendasi' => [
                'rating' => $detail['rekomendasi']['rating']?->value,
                'alasan' => $detail['rekomendasi']['alasan'],
                'sementara' => $detail['rekomendasi']['sementara'],
                'berubah_setelah_penetapan' => $penilaian->rekomendasiBerubahSetelahPenetapan(),
            ],
            'batas_penutupan' => $detail['batas_penutupan']->toIso8601String(),
            'rhk' => $detail['rhk']->map(fn (Rhk $rhk): array => [
                'id' => $rhk->id,
                'jenis' => $rhk->jenis,
                'teks_rhk' => $rhk->teks_rhk,
                'umpan_balik' => $detail['umpan_balik_rhk']->get($rhk->id),
                'tugas' => ($tugasPerRhk->get($rhk->id) ?? collect())->map($petaTugas)->values(),
            ])->values(),
            'tugas_tanpa_rhk' => ($tugasPerRhk->get(self::KUNCI_TANPA_RHK) ?? collect())->map($petaTugas)->values(),
            'perilaku' => $detail['perilaku'],
            'izin' => [
                'tetapkan' => $penonton->can('tetapkan', $penilaian),
                'buka_kunci' => $penonton->can('bukaKunci', $penilaian),
            ],
            'uji_coba' => ! config('penugasan.kinerja.sop_berlaku'),
        ];
    }
}
