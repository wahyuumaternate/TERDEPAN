<?php

namespace Modules\Penugasan\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Penugasan\Database\Seeders\Concerns\MembuatPegawaiSeed;
use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;

/**
 * Data contoh SKP, RHK, indikator, ekspektasi perilaku, dan rencana aksi untuk mencoba
 * modul kinerja di lokal (khusus non-production). Memakai pegawai sintetis
 * *.seed.penugasan@test.local (password "password"), tidak menyentuh data pegawai riil.
 *
 * Skenario (tahun berjalan):
 * - Kabid Ekonomi, Jafung Ekonomi, Pelaksana Ekonomi 1: SKP sesuai e-Kinerja, rencana aksi
 *   Januari s.d. bulan berjalan.
 * - Pelaksana Ekonomi 2: SKP dikembalikan ke draf dengan catatan pemeriksa.
 * - Pelaksana Sekretariat: SKP versi 1 nonaktif (mutasi Juli) dan versi 2 aktif berstatus draf.
 * - Kabid IPW: SKP draf yang belum diperiksa Kaban.
 * - Gatek Ekonomi: SKP baru diisi, menunggu pemeriksaan Kabid Ekonomi.
 * - Pelaksana IPW: belum mencatat SKP.
 *
 * Idempotent: dilewati bila salah satu pegawai sintetis sudah memiliki SKP tahun berjalan.
 * Jalankan: php artisan db:seed --class="Modules\Penugasan\Database\Seeders\KinerjaDemoSeeder"
 */
class KinerjaDemoSeeder extends Seeder
{
    use MembuatPegawaiSeed;

    private int $tahun;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('KinerjaDemoSeeder: tidak dijalankan di production.');

            return;
        }

        $pegawai = $this->buatPegawaiTest();

        if ($pegawai === null) {
            $this->command?->warn('KinerjaDemoSeeder: master jabatan/bidang belum lengkap, dilewati.');

            return;
        }

        $this->tahun = now()->year;

        $sudahAda = Skp::withTrashed()
            ->whereIn('pegawai_id', collect($pegawai)->pluck('id'))
            ->where('tahun', $this->tahun)
            ->exists();

        if ($sudahAda) {
            $this->command?->info("KinerjaDemoSeeder: SKP contoh {$this->tahun} sudah ada, dilewati.");

            return;
        }

        DB::transaction(function () use ($pegawai): void {
            User::query()->whereIn('id', collect($pegawai)->pluck('id'))->update(['must_change_password' => false]);

            $this->skpKabidEkonomi($pegawai['kabid_ekonomi'], $pegawai['kaban']);
            $this->skpJafungEkonomi($pegawai['jafung_ekonomi'], $pegawai['kabid_ekonomi']);
            $this->skpPelaksanaEkonomi1($pegawai['pelaksana_ekonomi_1'], $pegawai['kabid_ekonomi']);
            $this->skpPelaksanaEkonomi2($pegawai['pelaksana_ekonomi_2'], $pegawai['kabid_ekonomi']);
            $this->skpPelaksanaSekretariat($pegawai['pelaksana_sekretariat'], $pegawai['kasubag']);
            $this->skpKabidIpw($pegawai['kabid_ipw']);
            $this->skpGatekEkonomi($pegawai['gatek_ekonomi'], $pegawai['kabid_ekonomi']);
        });

        $this->command?->info("KinerjaDemoSeeder: SKP contoh {$this->tahun} dibuat. Login (password: \"password\"):");
        $this->command?->table(['Akun', 'Yang bisa dicoba'], [
            ['kabid.ekonomi.seed.penugasan@test.local', 'SKP Bawahan: 1 perlu diperiksa (Gatek), 1 dikembalikan, 2 sesuai; SKP sendiri'],
            ['jafung.ekonomi.seed.penugasan@test.local', 'SKP lengkap: RHK utama & tambahan, ekspektasi perilaku, rencana aksi'],
            ['pelaksana.ekonomi1.seed.penugasan@test.local', 'SKP sesuai, rencana aksi setiap bulan'],
            ['pelaksana.ekonomi2.seed.penugasan@test.local', 'SKP draf dengan catatan pemeriksa'],
            ['pelaksana.sekretariat.seed.penugasan@test.local', 'SKP versi 2 (mutasi), versi 1 nonaktif'],
            ['kasubag.seed.penugasan@test.local', 'SKP Bawahan: memeriksa SKP versi 2 Pelaksana Sekretariat'],
            ['kaban.seed.penugasan@test.local', 'Memeriksa SKP Kabid IPW (draf) dan melihat semua SKP'],
        ]);
    }

    private function skpKabidEkonomi(User $pegawai, User $penilai): void
    {
        $skp = $this->skp($pegawai, $penilai, sesuai: true);

        $this->rhk($skp, 1, Rhk::JENIS_UTAMA,
            'Meningkatnya kualitas perencanaan pembangunan bidang perekonomian dan perdagangan',
            [
                ['kuantitas', 'Jumlah dokumen perencanaan bidang perekonomian yang disusun', '4 dokumen'],
                ['kualitas', 'Persentase usulan program bidang perekonomian yang diakomodasi dalam RKPD', '80%'],
            ],
            [
                1 => ['Mengoordinasikan penyusunan rancangan awal RKPD bidang perekonomian', 1, 'dokumen'],
                4 => ['Memimpin forum perangkat daerah bidang perekonomian', 1, 'kegiatan'],
                8 => ['Menelaah rancangan KUA-PPAS bidang perekonomian', 1, 'dokumen'],
            ],
        );

        $this->rhk($skp, 2, Rhk::JENIS_UTAMA,
            'Terlaksananya pengendalian dan evaluasi program prioritas bidang perekonomian',
            [['kuantitas', 'Jumlah laporan evaluasi program prioritas', '4 laporan']],
            [3 => ['Mereviu laporan evaluasi triwulan I', 1, 'laporan'], 6 => ['Mereviu laporan evaluasi triwulan II', 1, 'laporan'], 9 => ['Mereviu laporan evaluasi triwulan III', 1, 'laporan']],
        );
    }

    private function skpJafungEkonomi(User $pegawai, User $penilai): void
    {
        $skp = $this->skp($pegawai, $penilai, sesuai: true);

        $this->rhk($skp, 1, Rhk::JENIS_UTAMA,
            'Tersusunnya dokumen RKPD bidang perekonomian dan perdagangan yang berkualitas',
            [
                ['kuantitas', 'Jumlah dokumen RKPD bidang perekonomian yang disusun', '1 dokumen'],
                ['waktu', 'Ketepatan waktu penyelesaian dokumen', '12 bulan'],
            ],
            [
                1 => ['Menyusun rancangan awal RKPD bidang perekonomian', 1, 'dokumen'],
                2 => ['Menghimpun usulan program perangkat daerah mitra', 6, 'usulan'],
                3 => ['Menyiapkan bahan Musrenbang bidang perekonomian', 1, 'paket bahan'],
                5 => ['Menyusun rancangan akhir RKPD bidang perekonomian', 1, 'dokumen'],
            ],
            intervensi: 'Meningkatnya kualitas perencanaan pembangunan bidang perekonomian dan perdagangan',
        );

        $this->rhk($skp, 2, Rhk::JENIS_UTAMA,
            'Tersusunnya laporan monitoring dan evaluasi kegiatan perangkat daerah mitra bidang perekonomian',
            [
                ['kuantitas', 'Jumlah laporan monev yang disusun', '4 laporan'],
                ['kualitas', 'Laporan diterima tanpa revisi substansial', '100%'],
            ],
            [
                3 => ['Menyusun laporan monev triwulan I kegiatan UMKM dan koperasi', 1, 'laporan'],
                6 => ['Menyusun laporan monev triwulan II kegiatan ketahanan pangan', 1, 'laporan'],
                9 => ['Menyusun laporan monev triwulan III kegiatan pariwisata', 1, 'laporan'],
                12 => ['Menyusun laporan monev triwulan IV dan rekap tahunan', 1, 'laporan'],
            ],
        );

        $this->rhk($skp, 3, Rhk::JENIS_TAMBAHAN,
            'Terlaksananya dukungan teknis penyelenggaraan Musrenbang Provinsi',
            [['kuantitas', 'Jumlah kegiatan Musrenbang yang didukung', '1 kegiatan']],
            [4 => ['Menjadi notulis sidang kelompok bidang perekonomian Musrenbang Provinsi', 1, 'kegiatan']],
        );

        $this->ekspektasi($skp, [
            AspekBerakhlak::Kolaboratif->value => 'Aktif berkoordinasi dengan perangkat daerah mitra dan bidang lain dalam penyusunan RKPD.',
            AspekBerakhlak::BerorientasiPelayanan->value => 'Responsif terhadap permintaan data dari perangkat daerah dan pimpinan.',
            AspekBerakhlak::Kompeten->value => 'Mengikuti minimal satu pelatihan perencanaan pembangunan dalam setahun.',
        ]);
    }

    private function skpPelaksanaEkonomi1(User $pegawai, User $penilai): void
    {
        $skp = $this->skp($pegawai, $penilai, sesuai: true);

        $rencanaBulanan = collect(range(1, now()->month))->mapWithKeys(fn (int $bulan): array => [
            $bulan => ['Menghimpun dan merekap data indikator ekonomi bulan '.$this->namaBulan($bulan), 1, 'rekap data'],
        ])->all();

        $this->rhk($skp, 1, Rhk::JENIS_UTAMA,
            'Tersedianya data dan informasi perencanaan bidang perekonomian yang mutakhir',
            [['kuantitas', 'Jumlah rekap data indikator ekonomi', '12 rekap data']],
            $rencanaBulanan,
        );

        $this->rhk($skp, 2, Rhk::JENIS_UTAMA,
            'Terlaksananya dukungan administrasi penyusunan dokumen perencanaan bidang perekonomian',
            [['kuantitas', 'Jumlah dokumen pendukung yang disiapkan', '4 dokumen']],
            [2 => ['Menyiapkan undangan dan bahan rapat koordinasi RKPD', 1, 'dokumen'], 7 => ['Menyiapkan bahan rapat evaluasi semester I', 1, 'dokumen']],
        );

        $this->ekspektasi($skp, [
            AspekBerakhlak::Akuntabel->value => 'Data yang direkap disertai sumber dan tanggal pemutakhiran.',
        ]);
    }

    private function skpPelaksanaEkonomi2(User $pegawai, User $penilai): void
    {
        $skp = $this->skp($pegawai, $penilai, sesuai: false);
        $diperiksa = Carbon::create($this->tahun, 1, 20, 10);

        $this->rhk($skp, 1, Rhk::JENIS_UTAMA,
            'Tersedianya bahan analisis perencanaan sektor perdagangan',
            [['kuantitas', 'Jumlah bahan analisis yang disusun', '6 bahan analisis']],
            [now()->month => ['Menyusun bahan analisis neraca perdagangan', 1, 'bahan analisis']],
        );

        $this->rhk($skp, 2, Rhk::JENIS_UTAMA,
            'Terlaksananya pengelolaan arsip dokumen perencanaan bidang perekonomian',
            [['kuantitas', 'Jumlah dokumen yang diarsipkan', '4 dokumen']],
            [],
        );

        // Dikembalikan pemeriksa dan belum diubah sejak itu (updated_at = diperiksa_at).
        $skp->forceFill([
            'diperiksa_oleh' => $penilai->id,
            'diperiksa_at' => $diperiksa,
            'updated_at' => $diperiksa,
            'catatan_pemeriksa' => 'RHK 2 belum sama dengan e-Kinerja: target indikator kuantitas tertulis 4 dokumen, di e-Kinerja 6 dokumen. Mohon disesuaikan.',
        ])->save();
    }

    private function skpPelaksanaSekretariat(User $pegawai, User $penilai): void
    {
        $lama = $this->skp($pegawai, $penilai, sesuai: true);
        $lama->update(['is_aktif' => false, 'periode_selesai' => Carbon::create($this->tahun, 6, 30)]);
        $this->rhk($lama, 1, Rhk::JENIS_UTAMA,
            'Terlaksananya pengelolaan administrasi kepegawaian bidang',
            [['kuantitas', 'Jumlah layanan administrasi kepegawaian', '6 layanan']],
            [1 => ['Memutakhirkan data DUK pegawai', 1, 'dokumen'], 3 => ['Menyiapkan usulan kenaikan pangkat periode April', 1, 'berkas']],
        );

        $baru = $this->skp($pegawai, $penilai, sesuai: false, versi: 2, mulai: Carbon::create($this->tahun, 7, 1));
        $this->rhk($baru, 1, Rhk::JENIS_UTAMA,
            'Terlaksananya pengelolaan keuangan dan aset sekretariat',
            [['kuantitas', 'Jumlah laporan keuangan yang disusun', '6 laporan']],
            [now()->month => ['Menyusun laporan realisasi anggaran bulan '.$this->namaBulan(now()->month), 1, 'laporan']],
        );
    }

    private function skpGatekEkonomi(User $pegawai, User $penilai): void
    {
        $skp = $this->skp($pegawai, $penilai, sesuai: false);
        $this->rhk($skp, 1, Rhk::JENIS_UTAMA,
            'Terlaksananya dukungan teknis pengolahan data dan dokumentasi bidang perekonomian',
            [
                ['kuantitas', 'Jumlah dokumentasi kegiatan bidang yang dikelola', '12 dokumentasi'],
                ['waktu', 'Ketepatan waktu penyerahan dokumentasi', '12 bulan'],
            ],
            [now()->month => ['Mendokumentasikan rapat koordinasi bidang perekonomian', 2, 'dokumentasi']],
        );
    }

    private function skpKabidIpw(User $pegawai): void
    {
        $penilai = $pegawai->pejabatPenilai();

        if (! $penilai) {
            return;
        }

        $skp = $this->skp($pegawai, $penilai, sesuai: false);
        $this->rhk($skp, 1, Rhk::JENIS_UTAMA,
            'Meningkatnya keterpaduan perencanaan infrastruktur dan pengembangan wilayah',
            [['kuantitas', 'Jumlah dokumen perencanaan infrastruktur yang disusun', '3 dokumen']],
            [],
        );
    }

    private function skp(User $pegawai, User $penilai, bool $sesuai, int $versi = 1, ?Carbon $mulai = null): Skp
    {
        return Skp::create([
            'pegawai_id' => $pegawai->id,
            'pejabat_penilai_id' => $penilai->id,
            'tahun' => $this->tahun,
            'versi' => $versi,
            'periode_mulai' => ($mulai ?? Carbon::create($this->tahun, 1, 1))->toDateString(),
            'periode_selesai' => Carbon::create($this->tahun, 12, 31)->toDateString(),
            'status' => $sesuai ? Skp::STATUS_SESUAI_EKINERJA : Skp::STATUS_DRAF,
            'diperiksa_oleh' => $sesuai ? $penilai->id : null,
            'diperiksa_at' => $sesuai ? ($mulai ?? Carbon::create($this->tahun, 1, 15, 9))->copy()->addDays(14) : null,
        ]);
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $indikator  [aspek, teks, target]
     * @param  array<int, array{0: string, 1: int|null, 2: string|null}>  $rencanaPerBulan  bulan => [uraian, target, satuan]
     */
    private function rhk(Skp $skp, int $urutan, string $jenis, string $teks, array $indikator, array $rencanaPerBulan, ?string $intervensi = null): Rhk
    {
        $rhk = $skp->rhk()->create([
            'urutan' => $urutan,
            'jenis' => $jenis,
            'teks_rhk' => $teks,
            'rhk_atasan_diintervensi' => $intervensi,
        ]);

        foreach ($indikator as [$aspek, $teksIndikator, $target]) {
            $rhk->indikator()->create(['aspek' => $aspek, 'teks_indikator' => $teksIndikator, 'target' => $target]);
        }

        foreach ($rencanaPerBulan as $bulan => [$uraian, $target, $satuan]) {
            $rhk->rencanaAksi()->create([
                'tahun' => $skp->tahun,
                'bulan' => $bulan,
                'uraian' => $uraian,
                'target_kuantitas' => $target,
                'satuan' => $satuan,
            ]);
        }

        return $rhk;
    }

    /**
     * @param  array<string, string>  $perAspek
     */
    private function ekspektasi(Skp $skp, array $perAspek): void
    {
        foreach ($perAspek as $aspek => $ekspektasi) {
            $skp->ekspektasiPerilaku()->create(['aspek' => $aspek, 'ekspektasi' => $ekspektasi]);
        }
    }

    private function namaBulan(int $bulan): string
    {
        return Carbon::create($this->tahun, $bulan, 1)->locale('id')->translatedFormat('F');
    }
}
