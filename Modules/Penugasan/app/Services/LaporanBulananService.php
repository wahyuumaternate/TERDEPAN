<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Penugasan\Data\LaporanBulanan;
use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Models\BuktiDukungLink;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\RealisasiTeks;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Models\UmpanBalikPerilaku;

/**
 * Laporan bulanan siap salin (PRD E7): per RHK sesuai urutan SKP berisi rencana aksi,
 * realisasi (otomatis atau suntingan), link bukti dukung, dan umpan balik atasan; lalu
 * Tugas Lain-lain dan penutup penilaian. Pegawai Kontrak mendapat laporan kegiatan (FR-7.10).
 * Seluruh data dimuat dengan sejumlah query tetap, tidak bergantung jumlah tugas (NFR-5).
 */
class LaporanBulananService
{
    public function __construct(
        private readonly RekapKinerjaBulanan $rekap,
        private readonly PenyusunKalimatRealisasi $kalimat,
        private readonly BuktiDukungLinkService $linkService,
        private readonly PeriodeKinerja $periode,
    ) {}

    /**
     * @param  User  $penonton  link bukti dukung yang belum ada hanya dibuat saat pegawai membuka laporannya sendiri
     */
    public function susun(User $pegawai, int $tahun, int $bulan, User $penonton): LaporanBulanan
    {
        $pegawai->loadMissing('profile.atasanLangsung:id,nama', 'profile.jabatan:id,nama');
        $modeKegiatan = ! $pegawai->isAsn();

        $penilaian = $modeKegiatan ? null : PenilaianPeriodik::query()
            ->with('umpanBalikRhk')
            ->where('pegawai_id', $pegawai->id)
            ->untukPeriode($tahun, $bulan)
            ->first();
        $final = (bool) $penilaian?->sudahDitetapkan();
        $tampilkanPenilaian = ! $modeKegiatan && ($final || ! $penonton->is($pegawai));

        $tugas = $this->rekap->queryTugas($pegawai, $tahun, $bulan)
            ->with('rencanaAksi:id,rhk_id')
            ->orderBy('deadline_terbaru')
            ->get();
        $tugasPerRencanaAksi = $tugas->whereNotNull('rencana_aksi_id')->groupBy('rencana_aksi_id');

        $link = BuktiDukungLink::query()->aktif()
            ->where('pegawai_id', $pegawai->id)
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->get()
            ->keyBy(fn (BuktiDukungLink $item): string => $item->rhk_id ?? '');
        $bolehBuatLink = $penonton->is($pegawai);
        $linkUntuk = function (?string $rhkId, Collection $tugasDiterima) use ($link, $bolehBuatLink, $pegawai, $tahun, $bulan, $penonton): ?BuktiDukungLink {
            $ada = $link->get($rhkId ?? '');

            if ($ada === null && $bolehBuatLink && $tugasDiterima->isNotEmpty()) {
                $ada = $this->linkService->dapatkanAtauBuat($pegawai, $rhkId, $tahun, $bulan, $penonton);
            }

            return $ada;
        };

        $daftarRhk = $modeKegiatan ? collect() : $this->rhkSkp($pegawai, $tahun, $bulan);
        $umpanBalikRhk = $tampilkanPenilaian ? ($penilaian?->umpanBalikRhk->pluck('umpan_balik', 'rhk_id') ?? collect()) : collect();

        $rhk = $daftarRhk->values()->map(function (Rhk $item, int $indeks) use ($tugasPerRencanaAksi, $linkUntuk, $umpanBalikRhk): array {
            $tugasRhk = $item->rencanaAksi->flatMap(fn (RencanaAksi $ra) => $tugasPerRencanaAksi->get($ra->id, collect()));
            $linkRhk = $linkUntuk($item->id, $tugasRhk->filter(fn (Penugasan $t): bool => $t->sudahDiterima()));

            return [
                'id' => $item->id,
                'nomor' => $indeks + 1,
                'jenis' => $item->jenis,
                'teks_rhk' => $item->teks_rhk,
                'rencana_aksi' => $item->rencanaAksi->map(fn (RencanaAksi $ra): array => $this->barisRencanaAksi(
                    $ra,
                    $tugasPerRencanaAksi->get($ra->id, collect()),
                ))->values()->all(),
                'tugas' => $tugasRhk->map(fn (Penugasan $t): array => $this->barisTugas($t))->values()->all(),
                'link_bukti_dukung' => $linkRhk?->url(),
                'link_id' => $linkRhk?->id,
                'umpan_balik_atasan' => $umpanBalikRhk->get($item->id),
            ];
        })->all();

        $lainLain = $modeKegiatan ? $tugas : $tugas->whereNull('rencana_aksi_id');
        $lainLainDiterima = $lainLain->filter(fn (Penugasan $t): bool => $t->sudahDiterima())->values();
        $linkLainLain = $linkUntuk(null, $lainLainDiterima);

        return new LaporanBulanan(
            pegawai: $pegawai,
            pejabatPenilai: $pegawai->profile?->atasanLangsung,
            tahun: $tahun,
            bulan: $bulan,
            status: $final ? LaporanBulanan::STATUS_FINAL : LaporanBulanan::STATUS_DRAF,
            isUjiCoba: $final ? (bool) $penilaian->is_uji_coba : ! config('penugasan.kinerja.sop_berlaku'),
            modeKegiatan: $modeKegiatan,
            terkunci: $this->periode->terkunciUntuk($pegawai, $tahun, $bulan),
            tampilkanPenilaian: $tampilkanPenilaian,
            rhk: $rhk,
            tugasLainLain: [
                'tugas' => $lainLain->map(fn (Penugasan $t): array => $this->barisTugas($t))->values()->all(),
                'realisasi' => $this->kalimat->susun($lainLainDiterima),
                'link_bukti_dukung' => $linkLainLain?->url(),
                'link_id' => $linkLainLain?->id,
            ],
            penutup: $modeKegiatan ? [] : $this->penutup($pegawai, $tahun, $bulan, $penilaian, $tampilkanPenilaian),
        );
    }

    /**
     * FR-7.3: simpan suntingan kalimat realisasi; kalimat otomatis tidak lagi dipakai.
     */
    public function simpanRealisasi(RencanaAksi $rencanaAksi, string $teks, User $pegawai): RealisasiTeks
    {
        return RealisasiTeks::query()->updateOrCreate(
            ['rencana_aksi_id' => $rencanaAksi->id],
            ['teks_realisasi' => trim($teks), 'diubah_oleh' => $pegawai->id],
        );
    }

    /**
     * Kembali ke kalimat otomatis.
     */
    public function resetRealisasi(RencanaAksi $rencanaAksi): void
    {
        RealisasiTeks::query()->where('rencana_aksi_id', $rencanaAksi->id)->delete();
    }

    /**
     * RHK SKP aktif sesuai urutan SKP, beserta rencana aksi bulan itu dan suntingan realisasinya.
     *
     * @return Collection<int, Rhk>
     */
    private function rhkSkp(User $pegawai, int $tahun, int $bulan): Collection
    {
        $skp = Skp::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('tahun', $tahun)
            ->aktif()
            ->with(['rhk.rencanaAksi' => fn ($query) => $query->untukPeriode($tahun, $bulan)->orderBy('created_at')->with('realisasiTeks')])
            ->first();

        return $skp?->rhk ?? collect();
    }

    /**
     * @param  Collection<int, Penugasan>  $tugas
     * @return array<string, mixed>
     */
    private function barisRencanaAksi(RencanaAksi $rencanaAksi, Collection $tugas): array
    {
        $diterima = $tugas->filter(fn (Penugasan $t): bool => $t->sudahDiterima())->values();
        $otomatis = $this->kalimat->susun($diterima);
        /** @var RealisasiTeks|null $suntingan */
        $suntingan = $rencanaAksi->realisasiTeks;

        return [
            'id' => $rencanaAksi->id,
            'uraian' => $rencanaAksi->uraian,
            'target' => $rencanaAksi->target_kuantitas !== null
                ? PenyusunKalimatRealisasi::angka((float) $rencanaAksi->target_kuantitas).' '.$rencanaAksi->satuan
                : null,
            'realisasi' => $suntingan?->teks_realisasi ?? $otomatis,
            'realisasi_otomatis' => $otomatis,
            'is_disunting' => $suntingan !== null,
            'belum_ada_realisasi' => $diterima->isEmpty(),
            'jumlah_tugas_diterima' => $diterima->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function barisTugas(Penugasan $tugas): array
    {
        return [
            'id' => $tugas->id,
            'nama_tugas' => $tugas->nama_tugas,
            'deadline' => $tugas->deadlineLabel(),
            'diajukan' => $tugas->tanggal_diselesaikan ? Penugasan::formatDeadline($tugas->tanggal_diselesaikan) : null,
            'status' => $tugas->statusLabel(),
            'diterima' => $tugas->sudahDiterima(),
            'ketepatan_waktu' => $tugas->ketepatan_waktu?->label(),
            'kualitas' => $tugas->kualitas?->label(),
            'capaian' => $tugas->capaian_kuantitas !== null
                ? PenyusunKalimatRealisasi::angka((float) $tugas->capaian_kuantitas).' '.$tugas->satuan
                : null,
        ];
    }

    /**
     * FR-7.5: rating, umpan balik perilaku, dan predikat; kosong selama belum ditetapkan.
     *
     * @return array<string, ?string>
     */
    private function penutup(User $pegawai, int $tahun, int $bulan, ?PenilaianPeriodik $penilaian, bool $tampilkanPenilaian): array
    {
        $ditetapkan = (bool) $penilaian?->sudahDitetapkan();
        $rekomendasi = $penilaian?->rekomendasi_saat_penetapan ?? $penilaian?->rekomendasi_rating_hasil_kerja;

        $umpanBalikPerilaku = null;
        if ($tampilkanPenilaian) {
            $perilaku = UmpanBalikPerilaku::query()->with('aspek')->where('pegawai_id', $pegawai->id)->untukPeriode($tahun, $bulan)->first();
            $urutan = array_flip(AspekBerakhlak::values());
            $umpanBalikPerilaku = $perilaku?->aspek
                ->sortBy(fn ($item): int => $urutan[$item->aspek->value])
                ->map(fn ($item): string => $item->aspek->label().': '.$item->umpan_balik)
                ->implode("\n") ?: null;
        }

        return [
            'rating_hasil_kerja' => $ditetapkan ? $penilaian->rating_hasil_kerja->label() : null,
            'rekomendasi' => $tampilkanPenilaian ? $rekomendasi?->label() : null,
            'rating_perilaku' => $ditetapkan ? $penilaian->rating_perilaku?->label() : null,
            'umpan_balik_perilaku' => $umpanBalikPerilaku,
            'predikat' => $ditetapkan ? $penilaian->predikat?->label() : null,
        ];
    }
}
