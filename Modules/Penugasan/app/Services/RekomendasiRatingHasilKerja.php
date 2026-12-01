<?php

namespace Modules\Penugasan\Services;

use Modules\Penugasan\Enums\RatingEkspektasi;

/**
 * Rekomendasi rating hasil kerja (PRD BR-5). Fungsi murni atas angka rekap; ambang dari
 * config('penugasan.kinerja.rekomendasi'). Syarat rencana aksi tanpa realisasi baru berlaku
 * setelah periode ditutup; sebelum itu rekomendasi bersifat sementara.
 */
class RekomendasiRatingHasilKerja
{
    /**
     * @param  array<string, mixed>  $rekap  hasil RekapKinerjaBulanan::hitung()
     */
    public function tentukan(array $rekap): ?RatingEkspektasi
    {
        return $this->jelaskan($rekap)['rating'];
    }

    /**
     * Rating beserta alasan yang terpenuhi, untuk ditampilkan ke pejabat penilai.
     *
     * @param  array<string, mixed>  $rekap
     * @return array{rating: ?RatingEkspektasi, alasan: array<int, string>, sementara: bool}
     */
    public function jelaskan(array $rekap): array
    {
        $ambang = config('penugasan.kinerja.rekomendasi');
        $sementara = ! ($rekap['periode_ditutup'] ?? false);
        $jumlahTugas = (int) $rekap['jumlah_tugas'];

        if ($rekap['sebelum_berlaku'] ?? false) {
            return ['rating' => null, 'alasan' => ['Periode ini sebelum model penilaian baru berlaku ('.config('penugasan.kinerja.berlaku_mulai').'); rekap tidak dihitung.'], 'sementara' => $sementara];
        }

        if ($jumlahTugas === 0) {
            return ['rating' => null, 'alasan' => ['Tidak ada tugas yang jatuh tempo pada bulan ini.'], 'sementara' => $sementara];
        }

        $tepatWaktu = $rekap['persentase_tepat_waktu'] === null ? null : (float) $rekap['persentase_tepat_waktu'];
        $terverifikasi = (int) $rekap['jumlah_terverifikasi'];
        $persenDiBawah = RekapKinerjaBulanan::persen((int) $rekap['jumlah_kualitas_di_bawah'], $terverifikasi) ?? 0.0;
        $persenDiAtas = RekapKinerjaBulanan::persen((int) $rekap['jumlah_kualitas_di_atas'], $terverifikasi) ?? 0.0;
        $tanpaRealisasi = $sementara ? 0 : (int) $rekap['jumlah_rencana_aksi_tanpa_realisasi'];

        $alasanDiBawah = array_values(array_filter([
            $tepatWaktu !== null && $tepatWaktu < $ambang['ambang_tepat_waktu_min']
                ? sprintf('Ketepatan waktu %s%% < %s%%', self::angka($tepatWaktu), $ambang['ambang_tepat_waktu_min']) : null,
            $persenDiBawah > $ambang['ambang_kualitas_di_bawah_maks']
                ? sprintf('Kualitas Di Bawah Ekspektasi %s%% > %s%%', self::angka($persenDiBawah), $ambang['ambang_kualitas_di_bawah_maks']) : null,
            $tanpaRealisasi > 0
                ? sprintf('%d rencana aksi tanpa tugas Diterima', $tanpaRealisasi) : null,
        ]));

        if ($alasanDiBawah !== []) {
            return ['rating' => RatingEkspektasi::DiBawah, 'alasan' => $alasanDiBawah, 'sementara' => $sementara];
        }

        $syaratDiAtas = [
            'Ketepatan waktu 100%' => $tepatWaktu !== null && $tepatWaktu >= 100,
            'Semua kuantitas Tercapai' => $terverifikasi > 0 && (int) $rekap['jumlah_kuantitas_tercapai'] === $terverifikasi,
            'Tidak ada kualitas Di Bawah' => (int) $rekap['jumlah_kualitas_di_bawah'] === 0,
            sprintf('Kualitas Di Atas ≥ %s%%', $ambang['ambang_kualitas_di_atas_min']) => $persenDiAtas >= $ambang['ambang_kualitas_di_atas_min'],
            sprintf('Minimal %d tugas', $ambang['minimal_tugas_di_atas']) => $jumlahTugas >= $ambang['minimal_tugas_di_atas'],
            'Semua rencana aksi terealisasi' => $sementara || (int) $rekap['jumlah_rencana_aksi_tanpa_realisasi'] === 0,
        ];

        if (! in_array(false, $syaratDiAtas, true)) {
            return ['rating' => RatingEkspektasi::DiAtas, 'alasan' => array_keys($syaratDiAtas), 'sementara' => $sementara];
        }

        $belumTerpenuhi = array_keys(array_filter($syaratDiAtas, fn (bool $terpenuhi): bool => ! $terpenuhi));

        return [
            'rating' => RatingEkspektasi::Sesuai,
            'alasan' => ['Tidak memenuhi syarat Di Bawah Ekspektasi', 'Syarat Di Atas Ekspektasi belum terpenuhi: '.implode(', ', $belumTerpenuhi)],
            'sementara' => $sementara,
        ];
    }

    private static function angka(float $nilai): string
    {
        return rtrim(rtrim(number_format($nilai, 2, ',', ''), '0'), ',');
    }
}
