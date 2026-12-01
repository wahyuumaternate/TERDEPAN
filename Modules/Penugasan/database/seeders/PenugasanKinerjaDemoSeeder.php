<?php

namespace Modules\Penugasan\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Penugasan\Database\Seeders\Concerns\MembuatPegawaiSeed;
use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Enums\HasilVerifikasi;
use Modules\Penugasan\Enums\KetepatanWaktu;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\PenugasanEviden;
use Modules\Penugasan\Models\PenugasanLampiran;
use Modules\Penugasan\Models\PerpanjanganWaktu;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Models\UmpanBalikPerilaku;
use Modules\Penugasan\Models\Verifikasi;

/**
 * Data contoh penugasan model baru (PRD E2) untuk dicoba di lokal: deadline berjam, kaitan
 * rencana aksi, ketepatan waktu, grup, tugas mandiri, perpanjangan, dan lampiran referensi.
 * Bergantung pada SKP dari KinerjaDemoSeeder (dijalankan lebih dulu bila belum ada).
 *
 * Skenario (pemberi tugas Kabid Ekonomi, relatif terhadap hari ini):
 * - Jafung Ekonomi: tugas pokok berjalan, terkait rencana aksi, deadline berjam + lampiran link;
 *   tugas pokok lewat deadline (status Terlambat).
 * - Pelaksana Ekonomi 1: tugas pokok baru tanpa rencana aksi (wajib dipilih saat menerima);
 *   tugas pokok Selesai tepat waktu; tugas tambahan Selesai terlambat 3 jam (Tugas Lain-lain);
 *   tugas mandiri menunggu persetujuan Kabid.
 * - Grup kolektif Jafung (koordinator) + Pelaksana Ekonomi 1, rencana aksi per anggota.
 * - Pelaksana Ekonomi 2: tugas tambahan dengan pengajuan perpanjangan menunggu keputusan.
 * - E3: tugas Selesai dan tugas berjalan Jafung punya bukti dukung link; tugas Selesai
 *   bertarget punya capaian kuantitas.
 * - E4: tugas Selesai tepat waktu sudah Diterima; tugas Selesai terlambat menunggu verifikasi Kabid.
 * - E5: umpan balik perilaku bulan lalu untuk Jafung dan Pelaksana 1 (rating sudah dipilih);
 *   bulan ini Jafung masih draf tanpa rating, Pelaksana lain belum diisi.
 *
 * Idempotent: dilewati bila tugas contoh sudah ada. Khusus non-production.
 * Jalankan: php artisan db:seed --class="Modules\Penugasan\Database\Seeders\PenugasanKinerjaDemoSeeder"
 */
class PenugasanKinerjaDemoSeeder extends Seeder
{
    use MembuatPegawaiSeed;

    public const PENANDA = '[Contoh E2]';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('PenugasanKinerjaDemoSeeder: tidak dijalankan di production.');

            return;
        }

        $pegawai = $this->buatPegawaiTest();

        if ($pegawai === null) {
            $this->command?->warn('PenugasanKinerjaDemoSeeder: master jabatan/bidang belum lengkap, dilewati.');

            return;
        }

        if (Penugasan::withTrashed()->where('nama_tugas', 'like', self::PENANDA.'%')->exists()) {
            $jumlah = $this->lengkapiBuktiDukung();
            $diverifikasi = $this->lengkapiVerifikasi();
            $perilaku = $this->lengkapiUmpanBalikPerilaku($pegawai['kabid_ekonomi'], $pegawai['jafung_ekonomi'], $pegawai['pelaksana_ekonomi_1']);
            $this->command?->info("PenugasanKinerjaDemoSeeder: penugasan contoh sudah ada, dilewati ({$jumlah} tugas dilengkapi bukti dukung, {$diverifikasi} diverifikasi, {$perilaku} umpan balik perilaku).");

            return;
        }

        if (! Skp::query()->where('pegawai_id', $pegawai['jafung_ekonomi']->id)->where('tahun', now()->year)->exists()) {
            $this->call(KinerjaDemoSeeder::class);
        }

        DB::transaction(function () use ($pegawai): void {
            $this->buatSkenario(
                $pegawai['kabid_ekonomi'],
                $pegawai['jafung_ekonomi'],
                $pegawai['pelaksana_ekonomi_1'],
                $pegawai['pelaksana_ekonomi_2'],
            );
            $this->lengkapiBuktiDukung();
            $this->lengkapiVerifikasi();
            $this->lengkapiUmpanBalikPerilaku($pegawai['kabid_ekonomi'], $pegawai['jafung_ekonomi'], $pegawai['pelaksana_ekonomi_1']);
        });

        $this->command?->info('PenugasanKinerjaDemoSeeder: penugasan contoh dibuat. Login (password: "password"):');
        $this->command?->table(['Akun', 'Yang bisa dicoba'], [
            ['kabid.ekonomi.seed.penugasan@test.local', 'Tugas Saya > Diberikan: verifikasi tugas Selesai (Diterima/Revisi/Ditolak), setujui tugas mandiri, putuskan perpanjangan; SKP Bawahan > Perilaku: umpan balik perilaku bulanan'],
            ['jafung.ekonomi.seed.penugasan@test.local', 'Tugas berjalan berjam + lampiran, tugas Terlambat, koordinator grup kolektif'],
            ['pelaksana.ekonomi1.seed.penugasan@test.local', 'Terima tugas pokok dengan memilih rencana aksi; filter RHK & bulan; tugas Selesai tepat waktu/terlambat'],
            ['pelaksana.ekonomi2.seed.penugasan@test.local', 'Tugas dengan pengajuan perpanjangan menunggu; tambah bukti dukung link/berkas'],
        ]);
    }

    private function buatSkenario(User $kabid, User $jafung, User $pelaksana1, User $pelaksana2): void
    {
        $hariIni = now()->startOfDay();

        $berjalan = $this->tugas($kabid, $jafung, 'Menyusun matriks usulan program prioritas perekonomian', [
            'jenis' => Penugasan::JENIS_POKOK,
            'status' => Penugasan::STATUS_PROSES,
            'tanggal_mulai' => $hariIni->copy()->subDays(2),
            'deadline' => $this->dalamBulanIni($hariIni->copy()->addDays(4))->setTime(14, 0),
            'diterima_at' => now()->subDays(2),
            'progress_persen' => 40,
            'target_value' => 1,
            'satuan' => 'matriks',
        ]);
        $this->lampiran($berjalan, $kabid, 'Format matriks usulan program (contoh)', 'https://example.com/format-matriks-usulan');

        $this->tugas($kabid, $jafung, 'Mengompilasi data realisasi investasi triwulan berjalan', [
            'jenis' => Penugasan::JENIS_POKOK,
            'status' => Penugasan::STATUS_TERLAMBAT,
            'tanggal_mulai' => $hariIni->copy()->subDays(7),
            'deadline' => $hariIni->copy()->subDay()->setTime(16, 0),
            'diterima_at' => now()->subDays(6),
            'progress_persen' => 70,
        ]);

        $this->tugas($kabid, $pelaksana1, 'Menyiapkan bahan paparan rapat koordinasi UMKM', [
            'jenis' => Penugasan::JENIS_POKOK,
            'status' => Penugasan::STATUS_PENDING,
            'tanggal_mulai' => $hariIni,
            'deadline' => $hariIni->copy()->endOfMonth()->setTime(23, 59, 59),
            'tanpa_rencana_aksi' => true,
        ]);

        $deadlineSelesai = $hariIni->copy()->subDays(8)->setTime(15, 0);
        $this->tugas($kabid, $pelaksana1, 'Merekap data harga bahan pokok pasar induk', [
            'jenis' => Penugasan::JENIS_POKOK,
            'status' => Penugasan::STATUS_SELESAI,
            'tanggal_mulai' => $deadlineSelesai->copy()->subDays(5)->startOfDay(),
            'deadline' => $deadlineSelesai,
            'diterima_at' => $deadlineSelesai->copy()->subDays(5),
            'diajukan' => $deadlineSelesai->copy()->subHours(2),
        ]);

        $deadlineTerlambat = $hariIni->copy()->subDays(4)->setTime(12, 0);
        $this->tugas($kabid, $pelaksana1, 'Mendampingi kunjungan lapangan tim provinsi', [
            'jenis' => Penugasan::JENIS_TAMBAHAN,
            'status' => Penugasan::STATUS_SELESAI,
            'tanggal_mulai' => $deadlineTerlambat->copy()->subDays(2)->startOfDay(),
            'deadline' => $deadlineTerlambat,
            'diterima_at' => $deadlineTerlambat->copy()->subDays(2),
            'diajukan' => $deadlineTerlambat->copy()->addHours(3),
        ]);

        $this->tugas($kabid, $pelaksana1, 'Menyusun ringkasan berita ekonomi daerah mingguan', [
            'jenis' => Penugasan::JENIS_POKOK,
            'status' => Penugasan::STATUS_PENDING,
            'tanggal_mulai' => $hariIni,
            'deadline' => $this->dalamBulanIni($hariIni->copy()->addDays(3))->setTime(23, 59, 59),
            'mandiri' => true,
        ]);

        $grupId = (string) Str::uuid();
        $deadlineGrup = $this->dalamBulanIni($hariIni->copy()->addDays(6))->setTime(10, 0);
        foreach ([$jafung, $pelaksana1] as $anggota) {
            $this->tugas($kabid, $anggota, 'Menyusun laporan pelaksanaan forum perangkat daerah', [
                'jenis' => Penugasan::JENIS_POKOK,
                'status' => Penugasan::STATUS_PENDING,
                'tanggal_mulai' => $hariIni,
                'deadline' => $deadlineGrup,
                'grup_id' => $grupId,
                'mode_grup' => Penugasan::MODE_GRUP_KOLEKTIF,
                'is_koordinator' => $anggota->is($jafung),
            ]);
        }

        $deadlinePerpanjangan = $this->dalamBulanIni($hariIni->copy()->addDay())->setTime(23, 59, 59);
        $perpanjangan = $this->tugas($kabid, $pelaksana2, 'Menginventarisasi data koperasi aktif per kabupaten', [
            'jenis' => Penugasan::JENIS_TAMBAHAN,
            'status' => Penugasan::STATUS_PROSES,
            'tanggal_mulai' => $hariIni->copy()->subDays(3),
            'deadline' => $deadlinePerpanjangan,
            'diterima_at' => now()->subDays(3),
            'progress_persen' => 50,
        ]);
        PerpanjanganWaktu::create([
            'penugasan_id' => $perpanjangan->id,
            'pegawai_id' => $pelaksana2->id,
            'deadline_lama' => $deadlinePerpanjangan,
            'deadline_diminta' => $deadlinePerpanjangan->copy()->addDays(3)->setTime(16, 0),
            'alasan_pengajuan' => 'Data dari dua kabupaten belum diterima.',
            'status' => PerpanjanganWaktu::STATUS_MENUNGGU,
            'ke_berapa' => 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $opsi
     */
    private function tugas(User $pemberi, User $pegawai, string $nama, array $opsi): Penugasan
    {
        $deadline = $opsi['deadline'];
        $mandiri = $opsi['mandiri'] ?? false;
        $rencanaAksi = ($opsi['tanpa_rencana_aksi'] ?? false)
            ? null
            : $this->rencanaAksiUntuk($pegawai, $deadline, $opsi['jenis'] === Penugasan::JENIS_POKOK ? Rhk::JENIS_UTAMA : Rhk::JENIS_TAMBAHAN, $nama);
        $diajukan = $opsi['diajukan'] ?? null;
        $menit = $diajukan && $diajukan->greaterThan($deadline) ? (int) ceil($deadline->diffInSeconds($diajukan) / 60) : 0;

        return Penugasan::create([
            'pegawai_id' => $pegawai->id,
            'pemberi_tugas_id' => $pemberi->id,
            'is_mandiri' => $mandiri,
            'status_approval' => $mandiri ? Penugasan::APPROVAL_PENDING : null,
            'grup_id' => $opsi['grup_id'] ?? null,
            'mode_grup' => $opsi['mode_grup'] ?? null,
            'is_koordinator' => $opsi['is_koordinator'] ?? false,
            'jenis' => $opsi['jenis'],
            'rencana_aksi_id' => $rencanaAksi?->id,
            'nama_tugas' => self::PENANDA.' '.$nama,
            'deskripsi' => $nama.' sebagai contoh penugasan model baru.',
            'tanggal_mulai' => $opsi['tanggal_mulai'],
            'tanggal_selesai' => $deadline,
            'deadline_terbaru' => $deadline,
            'target_value' => $opsi['target_value'] ?? null,
            'satuan' => $opsi['satuan'] ?? null,
            'status' => $opsi['status'],
            'diterima_at' => $opsi['diterima_at'] ?? null,
            'progress_persen' => $diajukan ? 100 : ($opsi['progress_persen'] ?? 0),
            'tanggal_diselesaikan' => $diajukan,
            'diajukan_selesai_pertama_at' => $diajukan,
            'ketepatan_waktu' => $diajukan ? ($menit > 0 ? KetepatanWaktu::Terlambat : KetepatanWaktu::TepatWaktu) : null,
            'menit_terlambat' => $diajukan ? $menit : null,
            'hari_terlambat' => $diajukan ? (int) ceil($menit / 1440) : null,
        ]);
    }

    /**
     * Rencana aksi pegawai di bulan deadline; dibuatkan pada RHK pertama berjenis sesuai bila
     * SKP aktif sesuai e-Kinerja belum punya rencana aksi di bulan itu.
     */
    private function rencanaAksiUntuk(User $pegawai, Carbon $deadline, string $jenisRhk, string $uraian): ?RencanaAksi
    {
        $rhk = Rhk::query()
            ->where('jenis', $jenisRhk)
            ->whereHas('skp', fn ($query) => $query->where('pegawai_id', $pegawai->id)->where('tahun', $deadline->year)->aktif()->sesuaiEkinerja())
            ->orderBy('urutan')
            ->first();

        if ($rhk === null) {
            return null;
        }

        return $rhk->rencanaAksi()->where('bulan', $deadline->month)->orderBy('created_at')->first()
            ?? $rhk->rencanaAksi()->create(['tahun' => $deadline->year, 'bulan' => $deadline->month, 'uraian' => $uraian, 'target_kuantitas' => 1, 'satuan' => 'kegiatan']);
    }

    /**
     * PRD E3: tugas contoh yang sudah Selesai dan tugas berjalan milik Jafung diberi bukti dukung
     * link; tugas Selesai bertarget diberi capaian. Idempotent per tugas sehingga juga
     * melengkapi data contoh E2 yang sudah ada di database lokal.
     */
    private function lengkapiBuktiDukung(): int
    {
        $tugas = Penugasan::query()
            ->where('nama_tugas', 'like', self::PENANDA.'%')
            ->where(fn ($query) => $query->where('status', Penugasan::STATUS_SELESAI)->orWhere('nama_tugas', 'like', '%matriks usulan%'))
            ->whereDoesntHave('buktiDukung')
            ->get();

        foreach ($tugas as $penugasan) {
            PenugasanEviden::create([
                'penugasan_id' => $penugasan->id,
                'jenis' => PenugasanEviden::JENIS_LINK,
                'url' => 'https://example.com/bukti/'.Str::slug(Str::after($penugasan->nama_tugas, self::PENANDA.' ')),
                'judul' => 'Bukti: '.Str::after($penugasan->nama_tugas, self::PENANDA.' '),
                'created_by' => $penugasan->pegawai_id,
            ]);

            if ($penugasan->status === Penugasan::STATUS_SELESAI && str_contains($penugasan->nama_tugas, 'harga bahan pokok')) {
                $penugasan->update(['target_value' => 4, 'satuan' => 'pasar', 'capaian_kuantitas' => 4]);
            }
        }

        return $tugas->count();
    }

    /**
     * PRD E4: tugas Selesai tepat waktu diberi verifikasi Diterima (Sesuai Ekspektasi);
     * tugas Selesai terlambat dibiarkan menunggu verifikasi Kabid. Idempotent.
     */
    private function lengkapiVerifikasi(): int
    {
        $tugas = Penugasan::query()
            ->where('nama_tugas', 'like', self::PENANDA.'%harga bahan pokok%')
            ->where('status', Penugasan::STATUS_SELESAI)
            ->whereNull('verifikasi_diterima_at')
            ->whereDoesntHave('verifikasi')
            ->get();

        foreach ($tugas as $penugasan) {
            $waktu = $penugasan->tanggal_diselesaikan?->copy()->addHours(3) ?? now();

            Verifikasi::create([
                'penugasan_id' => $penugasan->id,
                'verifikator_id' => $penugasan->pemberi_tugas_id,
                'hasil' => HasilVerifikasi::Diterima,
                'kualitas' => RatingEkspektasi::Sesuai,
                'kuantitas_tercapai' => true,
                'ketepatan_waktu' => $penugasan->ketepatan_waktu,
                'capaian_kuantitas' => $penugasan->capaian_kuantitas,
            ])->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();

            $penugasan->update([
                'kualitas' => RatingEkspektasi::Sesuai,
                'kuantitas_tercapai' => true,
                'verifikasi_diterima_at' => $waktu,
            ]);
        }

        return $tugas->count();
    }

    /**
     * PRD E5: umpan balik perilaku dari Kabid. Bulan lalu sudah lengkap dengan rating;
     * bulan ini Jafung masih draf tanpa rating. Baris yang sudah ada tidak diubah.
     */
    private function lengkapiUmpanBalikPerilaku(User $kabid, User $jafung, User $pelaksana1): int
    {
        $bulanLalu = now()->startOfMonth()->subMonthNoOverflow();
        $skenario = [
            [$jafung, $bulanLalu, RatingEkspektasi::DiAtas, [
                AspekBerakhlak::Kolaboratif->value => 'Menggerakkan koordinasi lintas bidang saat penyusunan laporan harga bahan pokok.',
                AspekBerakhlak::Akuntabel->value => 'Laporan selalu disertai sumber data yang dapat ditelusuri.',
            ]],
            [$pelaksana1, $bulanLalu, RatingEkspektasi::Sesuai, [
                AspekBerakhlak::Adaptif->value => 'Cepat menyesuaikan diri dengan format pelaporan baru.',
            ]],
            [$jafung, now(), null, [
                AspekBerakhlak::BerorientasiPelayanan->value => 'Responsif menjawab pertanyaan OPD mitra (catatan sementara).',
            ]],
        ];

        $dibuat = 0;

        foreach ($skenario as [$pegawai, $periode, $rating, $aspek]) {
            if (! $kabid->bawahanAsnLangsung()->whereKey($pegawai->id)->exists()) {
                continue;
            }

            $umpanBalik = UmpanBalikPerilaku::query()->firstOrCreate(
                ['pegawai_id' => $pegawai->id, 'tahun' => $periode->year, 'bulan' => $periode->month],
                ['penilai_id' => $kabid->id, 'rating_perilaku' => $rating],
            );

            if (! $umpanBalik->wasRecentlyCreated) {
                continue;
            }

            foreach ($aspek as $kunci => $teks) {
                $umpanBalik->aspek()->create(['aspek' => $kunci, 'umpan_balik' => $teks]);
            }

            $dibuat++;
        }

        return $dibuat;
    }

    private function lampiran(Penugasan $penugasan, User $pembuat, string $judul, string $url): void
    {
        PenugasanLampiran::create([
            'penugasan_id' => $penugasan->id,
            'jenis' => PenugasanLampiran::JENIS_LINK,
            'judul' => $judul,
            'url' => $url,
            'created_by' => $pembuat->id,
        ]);
    }

    /**
     * Pastikan deadline contoh tidak menyeberang ke bulan berikutnya agar rencana aksinya
     * tetap di bulan berjalan.
     */
    private function dalamBulanIni(Carbon $tanggal): Carbon
    {
        return $tanggal->month === now()->month ? $tanggal : now()->endOfMonth()->startOfDay();
    }
}
