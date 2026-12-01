<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Penugasan\Enums\Predikat;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\UmpanBalikPerilaku;

/**
 * Penilaian periodik bulanan (PRD E6): hitung rekap + rekomendasi, umpan balik per RHK,
 * penetapan rating & predikat oleh pejabat penilai, kunci dan buka kunci periode.
 */
class PenilaianPeriodikService
{
    private const KOLOM_PENETAPAN = ['rating_hasil_kerja', 'rating_perilaku', 'predikat', 'alasan_penyesuaian', 'status'];

    public function __construct(
        private readonly RekapKinerjaBulanan $rekap,
        private readonly RekomendasiRatingHasilKerja $rekomendasi,
        private readonly PeriodeKinerja $periode,
        private readonly CatatJejakAudit $jejakAudit,
    ) {}

    /**
     * Pegawai yang dinilai bulanan: ASN aktif/cuti yang punya pejabat penilai (Kaban tidak).
     *
     * @return Builder<User>
     */
    public function queryPegawaiDinilai(): Builder
    {
        return User::query()->whereHas('profile', fn (Builder $profile) => $profile
            ->whereIn('status_kepegawaian', UserProfile::STATUS_KEPEGAWAIAN_ASN)
            ->whereIn('status_aktif', UserProfile::STATUS_AKTIF_DINILAI)
            ->whereNotNull('atasan_langsung_id'));
    }

    public function dinilai(User $pegawai): bool
    {
        return $pegawai->isAsn() && $pegawai->profile?->atasan_langsung_id !== null;
    }

    public function temukanAtauBaru(User $pegawai, int $tahun, int $bulan): PenilaianPeriodik
    {
        return PenilaianPeriodik::query()->firstOrNew(
            ['pegawai_id' => $pegawai->id, 'tahun' => $tahun, 'bulan' => $bulan],
            ['penilai_id' => $pegawai->profile?->atasan_langsung_id],
        );
    }

    /**
     * Perbarui angka rekap dan rekomendasi. Rating yang sudah ditetapkan tidak disentuh;
     * periode yang sudah dikunci dibiarkan apa adanya.
     */
    public function hitungUlang(User $pegawai, int $tahun, int $bulan): PenilaianPeriodik
    {
        $penilaian = $this->temukanAtauBaru($pegawai, $tahun, $bulan);

        if ($penilaian->terkunci()) {
            return $penilaian;
        }

        $rekap = $this->rekap->hitung($pegawai, $tahun, $bulan);
        $rekomendasi = $this->rekomendasi->jelaskan($rekap);

        $penilaian->fill(array_intersect_key($rekap, array_flip(PenilaianPeriodik::KOLOM_REKAP)));
        $penilaian->rekomendasi_rating_hasil_kerja = $rekomendasi['rating'];
        $penilaian->rekomendasi_sementara = $rekomendasi['sementara'];
        $penilaian->rekap_dihitung_at = now();

        if (! $penilaian->sudahDitetapkan()) {
            $penilaian->penilai_id = $pegawai->profile?->atasan_langsung_id;
        }

        $penilaian->save();

        return $penilaian;
    }

    /**
     * Rekap dalam bentuk array untuk RekomendasiRatingHasilKerja, dari kolom tersimpan.
     *
     * @return array<string, mixed>
     */
    public function rekapTersimpan(PenilaianPeriodik $penilaian): array
    {
        return $penilaian->only(PenilaianPeriodik::KOLOM_REKAP)
            + [
                'periode_ditutup' => $this->periode->sudahDitutup($penilaian->tahun, $penilaian->bulan),
                'sebelum_berlaku' => ! $this->periode->berlakuModelBaru($penilaian->tahun, $penilaian->bulan),
            ];
    }

    /**
     * @return array{rating: ?RatingEkspektasi, alasan: array<int, string>, sementara: bool}
     */
    public function penjelasanRekomendasi(PenilaianPeriodik $penilaian): array
    {
        return $this->rekomendasi->jelaskan($this->rekapTersimpan($penilaian));
    }

    /**
     * FR-6.4: umpan balik per RHK (RHK SKP aktif pegawai pada tahun itu). Nilai kosong menghapus.
     *
     * @param  array<string, ?string>  $perRhk
     */
    public function simpanUmpanBalikRhk(PenilaianPeriodik $penilaian, array $perRhk): void
    {
        $rhkSah = Rhk::query()
            ->whereIn('id', array_keys($perRhk))
            ->whereHas('skp', fn (Builder $skp) => $skp->where('pegawai_id', $penilaian->pegawai_id)->where('tahun', $penilaian->tahun)->aktif())
            ->pluck('id');

        if ($rhkSah->count() !== count($perRhk)) {
            throw ValidationException::withMessages(['umpan_balik_rhk' => 'RHK tidak ditemukan pada SKP aktif pegawai tahun ini.']);
        }

        DB::transaction(function () use ($penilaian, $perRhk): void {
            if (! $penilaian->exists) {
                $penilaian->save();
            }

            foreach ($perRhk as $rhkId => $teks) {
                $teks = trim((string) $teks);

                if ($teks === '') {
                    $penilaian->umpanBalikRhk()->where('rhk_id', $rhkId)->delete();

                    continue;
                }

                $penilaian->umpanBalikRhk()->updateOrCreate(['rhk_id' => $rhkId], ['umpan_balik' => $teks]);
            }
        });
    }

    /**
     * FR-6.5–6.7: tetapkan (atau ubah penetapan) rating hasil kerja. Rating perilaku diambil
     * dari umpan balik perilaku E5; predikat dari kuadran BR-6. Alasan wajib bila rating
     * berbeda dari rekomendasi terbaru.
     *
     * @param  array{rating_hasil_kerja: string, alasan_penyesuaian?: ?string, umpan_balik_rhk?: array<string, ?string>}  $data
     */
    public function tetapkan(PenilaianPeriodik $penilaian, array $data, User $penilai): PenilaianPeriodik
    {
        $pegawai = $penilaian->pegawai;
        $penilaian = $this->hitungUlang($pegawai, $penilaian->tahun, $penilaian->bulan);

        $perilaku = UmpanBalikPerilaku::query()
            ->where('pegawai_id', $pegawai->id)
            ->untukPeriode($penilaian->tahun, $penilaian->bulan)
            ->first();

        if ($perilaku?->rating_perilaku === null) {
            throw ValidationException::withMessages([
                'rating_perilaku' => 'Isi umpan balik perilaku dan pilih rating perilaku sebelum menetapkan penilaian.',
            ]);
        }

        $rating = RatingEkspektasi::from($data['rating_hasil_kerja']);
        $alasan = trim((string) ($data['alasan_penyesuaian'] ?? ''));
        $berbeda = $rating !== $penilaian->rekomendasi_rating_hasil_kerja;

        if ($berbeda && $alasan === '') {
            throw ValidationException::withMessages([
                'alasan_penyesuaian' => 'Alasan wajib diisi karena rating berbeda dari rekomendasi sistem.',
            ]);
        }

        $aksi = $penilaian->sudahDitetapkan() ? 'ubah_penetapan' : 'tetapkan_penilaian';
        $statusBaru = $this->periode->sudahDitutup($penilaian->tahun, $penilaian->bulan) && $penilaian->kunci_dibuka_at !== null
            ? PenilaianPeriodik::STATUS_DIKUNCI
            : PenilaianPeriodik::STATUS_DITETAPKAN;

        DB::transaction(function () use ($penilaian, $data, $penilai, $perilaku, $rating, $alasan, $berbeda, $aksi, $statusBaru): void {
            if (! empty($data['umpan_balik_rhk'])) {
                $this->simpanUmpanBalikRhk($penilaian, $data['umpan_balik_rhk']);
            }

            $this->jejakAudit->rekamPerubahan($penilaian, $aksi, self::KOLOM_PENETAPAN, function (PenilaianPeriodik $model) use ($penilai, $perilaku, $rating, $alasan, $berbeda, $statusBaru): void {
                $model->forceFill([
                    'penilai_id' => $penilai->id,
                    'rating_hasil_kerja' => $rating,
                    'rating_perilaku' => $perilaku->rating_perilaku,
                    'predikat' => Predikat::dariKuadran($rating, $perilaku->rating_perilaku),
                    'alasan_penyesuaian' => $berbeda ? $alasan : null,
                    'rekomendasi_saat_penetapan' => $model->rekomendasi_rating_hasil_kerja,
                    'status' => $statusBaru,
                    'ditetapkan_at' => now(),
                    'dikunci_at' => $statusBaru === PenilaianPeriodik::STATUS_DIKUNCI ? now() : null,
                    'is_uji_coba' => ! config('penugasan.kinerja.sop_berlaku'),
                ])->save();
            }, null, $penilai);
        });

        return $penilaian->refresh();
    }

    /**
     * Rating perilaku diubah lewat umpan balik perilaku (E5) setelah penetapan: salin ke
     * penilaian, hitung ulang predikat, dan catat jejak audit.
     */
    public function sinkronkanRatingPerilaku(User $pegawai, int $tahun, int $bulan, ?RatingEkspektasi $rating, User $user): void
    {
        $penilaian = PenilaianPeriodik::query()
            ->where('pegawai_id', $pegawai->id)
            ->untukPeriode($tahun, $bulan)
            ->first();

        if ($penilaian === null || ! $penilaian->sudahDitetapkan() || $penilaian->rating_perilaku === $rating) {
            return;
        }

        if ($rating === null) {
            throw ValidationException::withMessages([
                'rating_perilaku' => 'Rating perilaku tidak dapat dikosongkan karena penilaian bulan ini sudah ditetapkan.',
            ]);
        }

        $this->jejakAudit->rekamPerubahan($penilaian, 'ubah_rating_perilaku', ['rating_perilaku', 'predikat'], fn (PenilaianPeriodik $model) => $model->forceFill([
            'rating_perilaku' => $rating,
            'predikat' => Predikat::dariKuadran($model->rating_hasil_kerja, $rating),
        ])->save(), null, $user);
    }

    /**
     * BR-10: kunci seluruh penilaian satu periode. Pegawai dinilai yang belum punya baris
     * dibuatkan rekapnya dulu; yang belum ditetapkan tetap dikunci dengan rating kosong.
     * Penilaian yang kuncinya pernah dibuka Admin tidak dikunci ulang otomatis.
     *
     * @return int jumlah penilaian yang dikunci
     */
    public function kunci(int $tahun, int $bulan): int
    {
        $this->queryPegawaiDinilai()->with('profile')->chunkById(100, function ($daftarPegawai) use ($tahun, $bulan): void {
            foreach ($daftarPegawai as $pegawai) {
                $this->hitungUlang($pegawai, $tahun, $bulan);
            }
        });

        return PenilaianPeriodik::query()
            ->untukPeriode($tahun, $bulan)
            ->where('status', '!=', PenilaianPeriodik::STATUS_DIKUNCI)
            ->whereNull('kunci_dibuka_at')
            ->update(['status' => PenilaianPeriodik::STATUS_DIKUNCI, 'dikunci_at' => now(), 'updated_at' => now()]);
    }

    public function bukaKunci(PenilaianPeriodik $penilaian, string $alasan, User $admin): PenilaianPeriodik
    {
        $this->jejakAudit->rekamPerubahan($penilaian, 'buka_kunci', ['status', 'dikunci_at'], fn (PenilaianPeriodik $model) => $model->forceFill([
            'status' => $model->rating_hasil_kerja !== null ? PenilaianPeriodik::STATUS_DITETAPKAN : PenilaianPeriodik::STATUS_BERJALAN,
            'dikunci_at' => null,
            'kunci_dibuka_at' => now(),
        ])->save(), $alasan, $admin);

        return $penilaian->refresh();
    }

    /**
     * FR-6.10: rekap triwulan = jumlah angka tiga bulan, lalu aturan BR-5 diterapkan pada total.
     * Bulan yang sudah dikunci memakai angka tersimpan; selainnya dihitung langsung.
     *
     * @return array{bulan: array<int, array<string, mixed>>, total: array<string, mixed>, rekomendasi: array<string, mixed>}
     */
    public function rekapTriwulan(User $pegawai, int $tahun, int $triwulan): array
    {
        $perBulan = [];

        foreach (range($triwulan * 3 - 2, $triwulan * 3) as $bulan) {
            $tersimpan = PenilaianPeriodik::query()->where('pegawai_id', $pegawai->id)->untukPeriode($tahun, $bulan)->first();
            $perBulan[$bulan] = $tersimpan?->terkunci()
                ? $this->rekapTersimpan($tersimpan)
                : $this->rekap->hitung($pegawai, $tahun, $bulan);
        }

        $total = $this->rekap->jumlahkan(array_values($perBulan));

        return ['bulan' => $perBulan, 'total' => $total, 'rekomendasi' => $this->rekomendasi->jelaskan($total)];
    }
}
