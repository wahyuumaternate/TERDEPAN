<?php

namespace Modules\Penugasan\Services;

use Modules\Penugasan\Data\LaporanBulanan;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor laporan bulanan ke CSV (FR-7.9). UTF-8 dengan BOM dan pemisah titik koma agar
 * langsung terbaca Excel berlokal Indonesia, tanpa paket tambahan.
 */
class EksporLaporanBulanan
{
    public const KOLOM = ['No', 'Bagian', 'RHK', 'Rencana Aksi', 'Realisasi', 'Bukti Dukung', 'Umpan Balik Atasan'];

    /**
     * @return array<int, array<int, string>>
     */
    public function baris(LaporanBulanan $laporan): array
    {
        $teks = $laporan->teksSalin();
        $baris = [];

        foreach ($laporan->rhk as $indeks => $rhk) {
            $kolom = $teks['rhk'][$indeks];
            $baris[] = [(string) $rhk['nomor'], 'RHK '.ucfirst($rhk['jenis']), $kolom['rhk'], $kolom['rencana_aksi'], $kolom['realisasi'], $kolom['bukti_dukung'], $kolom['umpan_balik_atasan']];
        }

        $baris[] = ['', $laporan->modeKegiatan ? 'Kegiatan' : 'Tugas Lain-lain', '', '', $teks['tugas_lain_lain']['realisasi'], $teks['tugas_lain_lain']['bukti_dukung'], ''];

        foreach ([
            'rating_hasil_kerja' => 'Rating hasil kerja',
            'rekomendasi' => 'Rekomendasi sistem',
            'rating_perilaku' => 'Rating perilaku',
            'umpan_balik_perilaku' => 'Umpan balik perilaku',
            'predikat' => 'Predikat',
        ] as $kunci => $label) {
            if (array_key_exists($kunci, $teks['penutup'])) {
                $baris[] = ['', $label, '', '', $teks['penutup'][$kunci], '', ''];
            }
        }

        return $baris;
    }

    public function csv(LaporanBulanan $laporan, string $namaBerkas): StreamedResponse
    {
        return response()->streamDownload(function () use ($laporan): void {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['Laporan Kinerja Bulanan', $laporan->pegawai->nama, $laporan->labelPeriode(), $laporan->final() ? 'Final' : 'Draf'], ';');
            fputcsv($keluaran, self::KOLOM, ';');

            foreach ($this->baris($laporan) as $baris) {
                fputcsv($keluaran, $baris, ';');
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
