<?php

namespace Modules\Penugasan\Data;

use App\Models\User;

/**
 * Laporan kinerja bulanan siap salin (PRD E7). Disusun LaporanBulananService; teksSalin()
 * dipakai web dan API supaya hasil salin identik.
 *
 * Bentuk `rhk[]`: id, nomor, jenis, teks_rhk, rencana_aksi[] (id, uraian, target, realisasi,
 * realisasi_otomatis, is_disunting, belum_ada_realisasi), tugas[], link_bukti_dukung,
 * link_id, umpan_balik_atasan.
 */
final readonly class LaporanBulanan
{
    public const STATUS_DRAF = 'draf';

    public const STATUS_FINAL = 'final';

    /**
     * @param  array<int, array<string, mixed>>  $rhk
     * @param  array{tugas: array<int, array<string, mixed>>, realisasi: string, link_bukti_dukung: ?string, link_id: ?string}  $tugasLainLain
     * @param  array<string, ?string>  $penutup
     */
    public function __construct(
        public User $pegawai,
        public ?User $pejabatPenilai,
        public int $tahun,
        public int $bulan,
        public string $status,
        public bool $isUjiCoba,
        public bool $modeKegiatan,
        public bool $terkunci,
        public bool $tampilkanPenilaian,
        public array $rhk,
        public array $tugasLainLain,
        public array $penutup,
    ) {}

    public function final(): bool
    {
        return $this->status === self::STATUS_FINAL;
    }

    public function labelPeriode(): string
    {
        return \Carbon\CarbonImmutable::create($this->tahun, $this->bulan, 1)->locale('id')->translatedFormat('F Y');
    }

    /**
     * Teks polos per kolom (tanpa HTML, baris baru dipertahankan).
     *
     * @return array{rhk: array<int, array<string, string>>, tugas_lain_lain: array<string, string>, penutup: array<string, string>}
     */
    public function teksSalin(): array
    {
        $rhk = array_map(function (array $item): array {
            $rencanaAksi = self::daftarBernomor(array_column($item['rencana_aksi'], 'uraian'));
            $realisasi = self::daftarBernomor(array_column($item['rencana_aksi'], 'realisasi'));
            $kolom = [
                'rhk' => $item['teks_rhk'],
                'rencana_aksi' => $rencanaAksi,
                'realisasi' => $realisasi,
                'bukti_dukung' => (string) $item['link_bukti_dukung'],
                'umpan_balik_atasan' => (string) $item['umpan_balik_atasan'],
            ];

            return $kolom + ['semua' => implode("\n\n", array_filter([
                "RHK {$item['nomor']}\n{$kolom['rhk']}",
                $rencanaAksi !== '' ? "Rencana aksi\n{$rencanaAksi}" : null,
                $realisasi !== '' ? "Realisasi\n{$realisasi}" : null,
                $kolom['bukti_dukung'] !== '' ? "Bukti dukung\n{$kolom['bukti_dukung']}" : null,
                $kolom['umpan_balik_atasan'] !== '' ? "Umpan balik atasan\n{$kolom['umpan_balik_atasan']}" : null,
            ]))];
        }, $this->rhk);

        return [
            'rhk' => $rhk,
            'tugas_lain_lain' => [
                'realisasi' => $this->tugasLainLain['realisasi'],
                'bukti_dukung' => (string) $this->tugasLainLain['link_bukti_dukung'],
            ],
            'penutup' => array_map(fn (?string $nilai): string => (string) $nilai, $this->penutup),
        ];
    }

    /**
     * Satu butir apa adanya; lebih dari satu diberi nomor per baris. Butir kosong dilewati.
     *
     * @param  array<int, ?string>  $butir
     */
    private static function daftarBernomor(array $butir): string
    {
        $butir = array_values(array_filter($butir, fn (?string $teks): bool => filled($teks)));

        if (count($butir) <= 1) {
            return $butir[0] ?? '';
        }

        return implode("\n", array_map(fn (string $teks, int $indeks): string => ($indeks + 1).'. '.$teks, $butir, array_keys($butir)));
    }
}
