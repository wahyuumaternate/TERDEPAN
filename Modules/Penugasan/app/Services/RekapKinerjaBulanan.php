<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Penugasan\Enums\HasilVerifikasi;
use Modules\Penugasan\Enums\KetepatanWaktu;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Verifikasi;

/**
 * Rekap kinerja bulanan seorang pegawai (PRD FR-6.1). Hanya menghitung, tidak menyimpan.
 * Tugas masuk periode menurut bulan deadline terbarunya (BR-1); seluruhnya dihitung lewat
 * agregat SQL agar tidak ada N+1.
 */
class RekapKinerjaBulanan
{
    public function __construct(private readonly PeriodeKinerja $periode) {}

    /**
     * Tugas pegawai yang jatuh tempo di periode: bukan pending (termasuk tugas mandiri yang
     * menunggu persetujuan) dan bukan ditolak pegawai/atasan sebelum dikerjakan.
     *
     * @return Builder<Penugasan>
     */
    public function queryTugas(User $pegawai, int $tahun, int $bulan): Builder
    {
        [$awal, $akhir] = $this->periode->rentang($tahun, $bulan);

        return Penugasan::query()
            ->where('pegawai_id', $pegawai->id)
            ->whereBetween('deadline_terbaru', [$awal, $akhir])
            ->whereNotIn('status', [Penugasan::STATUS_PENDING, Penugasan::STATUS_DITOLAK]);
    }

    /**
     * @return array<string, int|float|bool|null>
     */
    public function hitung(User $pegawai, int $tahun, int $bulan): array
    {
        $ditutup = $this->periode->sudahDitutup($tahun, $bulan);

        if (! $this->periode->berlakuModelBaru($tahun, $bulan)) {
            return $this->kosong() + ['periode_ditutup' => $ditutup, 'sebelum_berlaku' => true];
        }

        $tugas = $this->queryTugas($pegawai, $tahun, $bulan)
            ->toBase()
            ->selectRaw('count(*) as jumlah_tugas')
            ->selectRaw('count(*) filter (where ketepatan_waktu = ?) as jumlah_tepat_waktu', [KetepatanWaktu::TepatWaktu->value])
            ->selectRaw('count(*) filter (where ketepatan_waktu = ? or (ketepatan_waktu is null and deadline_terbaru < ?)) as jumlah_terlambat', [KetepatanWaktu::Terlambat->value, now()])
            ->selectRaw('count(*) filter (where kualitas is not null) as jumlah_terverifikasi')
            ->selectRaw('count(*) filter (where kuantitas_tercapai = true) as jumlah_kuantitas_tercapai')
            ->selectRaw('count(*) filter (where kualitas = ?) as jumlah_kualitas_di_atas', [RatingEkspektasi::DiAtas->value])
            ->selectRaw('count(*) filter (where kualitas = ?) as jumlah_kualitas_sesuai', [RatingEkspektasi::Sesuai->value])
            ->selectRaw('count(*) filter (where kualitas = ?) as jumlah_kualitas_di_bawah', [RatingEkspektasi::DiBawah->value])
            ->selectRaw('count(*) filter (where status = ?) as jumlah_ditolak', [Penugasan::STATUS_TIDAK_DITERIMA])
            ->first();

        $jumlahRevisi = Verifikasi::query()
            ->where('hasil', HasilVerifikasi::Revisi)
            ->whereIn('penugasan_id', $this->queryTugas($pegawai, $tahun, $bulan)->select('id'))
            ->count();

        $rencanaAksi = RencanaAksi::query()
            ->untukPeriode($tahun, $bulan)
            ->whereHas('rhk.skp', fn (Builder $skp) => $skp->where('pegawai_id', $pegawai->id)->aktif())
            ->toBase()
            ->selectRaw('count(*) as jumlah')
            ->selectRaw('count(*) filter (where not exists (
                select 1 from knj_penugasan p
                where p.rencana_aksi_id = knj_rencana_aksi.id
                  and p.verifikasi_diterima_at is not null
                  and p.deleted_at is null
            )) as tanpa_realisasi')
            ->first();

        $tepat = (int) $tugas->jumlah_tepat_waktu;
        $terlambat = (int) $tugas->jumlah_terlambat;

        return [
            'jumlah_tugas' => (int) $tugas->jumlah_tugas,
            'jumlah_tepat_waktu' => $tepat,
            'jumlah_terlambat' => $terlambat,
            'jumlah_terverifikasi' => (int) $tugas->jumlah_terverifikasi,
            'jumlah_kuantitas_tercapai' => (int) $tugas->jumlah_kuantitas_tercapai,
            'jumlah_kualitas_di_atas' => (int) $tugas->jumlah_kualitas_di_atas,
            'jumlah_kualitas_sesuai' => (int) $tugas->jumlah_kualitas_sesuai,
            'jumlah_kualitas_di_bawah' => (int) $tugas->jumlah_kualitas_di_bawah,
            'jumlah_revisi' => $jumlahRevisi,
            'jumlah_ditolak' => (int) $tugas->jumlah_ditolak,
            'jumlah_rencana_aksi' => (int) $rencanaAksi->jumlah,
            'jumlah_rencana_aksi_tanpa_realisasi' => (int) $rencanaAksi->tanpa_realisasi,
            'persentase_tepat_waktu' => self::persen($tepat, $tepat + $terlambat),
            'periode_ditutup' => $ditutup,
            'sebelum_berlaku' => false,
        ];
    }

    /**
     * Jumlahkan beberapa rekap bulanan (rekap triwulan, FR-6.10); persentase dihitung ulang.
     *
     * @param  array<int, array<string, mixed>>  $daftarRekap
     * @return array<string, int|float|bool|null>
     */
    public function jumlahkan(array $daftarRekap): array
    {
        $total = $this->kosong();

        foreach ($daftarRekap as $rekap) {
            foreach ($total as $kunci => $nilai) {
                if ($kunci !== 'persentase_tepat_waktu') {
                    $total[$kunci] = $nilai + (int) ($rekap[$kunci] ?? 0);
                }
            }
        }

        $total['persentase_tepat_waktu'] = self::persen($total['jumlah_tepat_waktu'], $total['jumlah_tepat_waktu'] + $total['jumlah_terlambat']);
        $total['periode_ditutup'] = collect($daftarRekap)->every(fn (array $rekap): bool => (bool) ($rekap['periode_ditutup'] ?? false));

        return $total;
    }

    public static function persen(int $bagian, int $total): ?float
    {
        return $total === 0 ? null : round($bagian / $total * 100, 2);
    }

    /**
     * @return array<string, int|null>
     */
    private function kosong(): array
    {
        return [
            'jumlah_tugas' => 0,
            'jumlah_tepat_waktu' => 0,
            'jumlah_terlambat' => 0,
            'jumlah_terverifikasi' => 0,
            'jumlah_kuantitas_tercapai' => 0,
            'jumlah_kualitas_di_atas' => 0,
            'jumlah_kualitas_sesuai' => 0,
            'jumlah_kualitas_di_bawah' => 0,
            'jumlah_revisi' => 0,
            'jumlah_ditolak' => 0,
            'jumlah_rencana_aksi' => 0,
            'jumlah_rencana_aksi_tanpa_realisasi' => 0,
            'persentase_tepat_waktu' => null,
        ];
    }
}
