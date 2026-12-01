<?php

namespace Modules\Penugasan\Services;

use Illuminate\Support\Collection;
use Modules\Penugasan\Models\Penugasan;

/**
 * Kalimat realisasi otomatis dari tugas Diterima (PRD FR-7.3), misalnya "Telah disusun
 * 3 laporan: (1) …; (2) …; (3) …". Tugas bercapaian dikelompokkan per satuan; tugas tanpa
 * target dirangkum sebagai jumlah tugas. Templat di lang/id/kinerja.php.
 */
class PenyusunKalimatRealisasi
{
    /**
     * @param  Collection<int, Penugasan>  $tugasDiterima
     */
    public function susun(Collection $tugasDiterima): string
    {
        if ($tugasDiterima->isEmpty()) {
            return '';
        }

        $bersatuan = $tugasDiterima->filter(fn (Penugasan $tugas): bool => $tugas->capaian_kuantitas !== null && filled($tugas->satuan));
        $kelompok = $bersatuan
            ->groupBy(fn (Penugasan $tugas): string => mb_strtolower(trim($tugas->satuan)))
            ->map(fn (Collection $daftar, string $satuan): string => $this->templat('per_satuan', [
                'total' => self::angka($daftar->sum(fn (Penugasan $tugas): float => (float) $tugas->capaian_kuantitas)),
                'satuan' => $satuan,
                'daftar' => $this->daftar($daftar),
            ]))
            ->values();

        $tanpaTarget = $tugasDiterima->diff($bersatuan);
        if ($tanpaTarget->isNotEmpty()) {
            $kelompok->push($this->templat('tanpa_target', [
                'jumlah' => $tanpaTarget->count(),
                'daftar' => $this->daftar($tanpaTarget),
            ]));
        }

        return ucfirst($kelompok->implode($this->templat('penghubung_kelompok'))).'.';
    }

    /**
     * @param  Collection<int, Penugasan>  $daftar
     */
    private function daftar(Collection $daftar): string
    {
        return $daftar->values()
            ->map(fn (Penugasan $tugas, int $indeks): string => $this->templat('butir', [
                'nomor' => $indeks + 1,
                'nama' => self::bersihkanNama($tugas->nama_tugas),
            ]))
            ->implode($this->templat('pemisah_butir'));
    }

    /**
     * @param  array<string, mixed>  $isian
     */
    private function templat(string $kunci, array $isian = []): string
    {
        return trans("penugasan::kinerja.realisasi.{$kunci}", $isian, 'id');
    }

    private static function bersihkanNama(string $nama): string
    {
        return rtrim(trim(preg_replace('/\s+/', ' ', $nama)), '.;');
    }

    public static function angka(float $nilai): string
    {
        return floor($nilai) === $nilai
            ? number_format($nilai, 0, ',', '.')
            : rtrim(rtrim(number_format($nilai, 2, ',', '.'), '0'), ',');
    }
}
