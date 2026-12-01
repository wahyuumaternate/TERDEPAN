<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;

/**
 * Pencatatan SKP salinan e-Kinerja beserta RHK, indikator, ekspektasi perilaku,
 * pemeriksaan oleh pejabat penilai, dan versi baru (PRD FR-1.1 – FR-1.5, FR-1.9).
 *
 * Setiap perubahan isi SKP yang sudah "sesuai e-Kinerja" mengembalikannya ke draf,
 * karena isinya perlu dicocokkan ulang oleh pejabat penilai.
 */
class SkpService
{
    public const AKSI_PERIKSA_SESUAI = 'skp_ditandai_sesuai';

    public const AKSI_PERIKSA_DRAF = 'skp_dikembalikan_ke_draf';

    public function __construct(private readonly CatatJejakAudit $jejakAudit) {}

    /**
     * @param  array{tahun: int, periode_mulai?: string|null, periode_selesai?: string|null}  $data
     */
    public function buat(User $pegawai, array $data): Skp
    {
        if (! $pegawai->isAsn()) {
            throw ValidationException::withMessages([
                'tahun' => 'SKP hanya untuk pegawai ASN (PNS, CPNS, PPPK).',
            ]);
        }

        $pejabatPenilai = $pegawai->pejabatPenilai();

        if (! $pejabatPenilai) {
            throw ValidationException::withMessages([
                'tahun' => 'Atasan langsung Anda belum tercatat, sehingga pejabat penilai SKP tidak dapat ditentukan. Hubungi admin kepegawaian.',
            ]);
        }

        $tahun = (int) $data['tahun'];

        if (Skp::query()->where('pegawai_id', $pegawai->id)->where('tahun', $tahun)->aktif()->exists()) {
            throw ValidationException::withMessages([
                'tahun' => "SKP tahun {$tahun} sudah ada. Gunakan \"Buat versi baru\" bila SKP berubah karena mutasi atau perubahan jabatan.",
            ]);
        }

        return Skp::create([
            'pegawai_id' => $pegawai->id,
            'pejabat_penilai_id' => $pejabatPenilai->id,
            'tahun' => $tahun,
            'periode_mulai' => $data['periode_mulai'] ?? "{$tahun}-01-01",
            'periode_selesai' => $data['periode_selesai'] ?? "{$tahun}-12-31",
        ]);
    }

    /**
     * @param  array{periode_mulai: string, periode_selesai: string}  $data
     */
    public function perbarui(Skp $skp, array $data): Skp
    {
        $skp->fill($data);

        if ($skp->isDirty()) {
            $this->kembalikanKeDrafBilaPerlu($skp);
            $skp->touch();
        }

        return $skp;
    }

    /**
     * @param  array{jenis: string, teks_rhk: string, rhk_atasan_diintervensi?: string|null, indikator: array<int, array{aspek: string, teks_indikator: string, target: string}>}  $data
     */
    public function simpanRhk(Skp $skp, array $data, ?Rhk $rhk = null): Rhk
    {
        return DB::transaction(function () use ($skp, $data, $rhk): Rhk {
            $atribut = [
                'jenis' => $data['jenis'],
                'teks_rhk' => $data['teks_rhk'],
                'rhk_atasan_diintervensi' => $data['rhk_atasan_diintervensi'] ?? null,
            ];

            if ($rhk) {
                $rhk->update($atribut);
                $rhk->indikator()->delete();
            } else {
                $rhk = $skp->rhk()->create($atribut + [
                    'urutan' => (int) $skp->rhk()->max('urutan') + 1,
                ]);
            }

            $rhk->indikator()->createMany($data['indikator']);

            $this->kembalikanKeDrafBilaPerlu($skp);
            $skp->touch();

            return $rhk->load('indikator');
        });
    }

    public function hapusRhk(Skp $skp, Rhk $rhk): void
    {
        if (Penugasan::withTrashed()->whereHas('rencanaAksi', fn ($query) => $query->where('rhk_id', $rhk->id))->exists()) {
            throw ValidationException::withMessages([
                'rhk' => 'RHK ini tidak dapat dihapus karena rencana aksinya sudah dikaitkan ke penugasan.',
            ]);
        }

        DB::transaction(function () use ($skp, $rhk): void {
            $rhk->delete();

            $skp->rhk()->get()->values()->each(
                fn (Rhk $sisa, int $indeks) => $sisa->update(['urutan' => $indeks + 1]),
            );

            $this->kembalikanKeDrafBilaPerlu($skp);
            $skp->touch();
        });
    }

    /**
     * Pindahkan RHK satu langkah ke atas atau ke bawah agar urutan sama dengan e-Kinerja.
     */
    public function pindahkanRhk(Skp $skp, Rhk $rhk, string $arah): void
    {
        $tetangga = $skp->rhk()
            ->where('urutan', $arah === 'naik' ? '<' : '>', $rhk->urutan)
            ->reorder('urutan', $arah === 'naik' ? 'desc' : 'asc')
            ->first();

        if (! $tetangga) {
            return;
        }

        DB::transaction(function () use ($rhk, $tetangga): void {
            [$urutanRhk, $urutanTetangga] = [$rhk->urutan, $tetangga->urutan];
            $rhk->update(['urutan' => $urutanTetangga]);
            $tetangga->update(['urutan' => $urutanRhk]);
        });
    }

    /**
     * @param  array<string, string|null>  $ekspektasiPerAspek  key = nilai AspekBerakhlak
     */
    public function simpanEkspektasiPerilaku(Skp $skp, array $ekspektasiPerAspek): void
    {
        DB::transaction(function () use ($skp, $ekspektasiPerAspek): void {
            foreach ($ekspektasiPerAspek as $aspek => $ekspektasi) {
                if (blank($ekspektasi)) {
                    $skp->ekspektasiPerilaku()->where('aspek', $aspek)->delete();

                    continue;
                }

                $skp->ekspektasiPerilaku()->updateOrCreate(['aspek' => $aspek], ['ekspektasi' => $ekspektasi]);
            }

            $this->kembalikanKeDrafBilaPerlu($skp);
            $skp->touch();
        });
    }

    public function tandaiSesuaiEkinerja(Skp $skp, User $pemeriksa): Skp
    {
        if ($skp->rhk()->doesntExist()) {
            throw ValidationException::withMessages([
                'hasil' => 'SKP belum memiliki RHK, sehingga belum dapat ditandai sesuai e-Kinerja.',
            ]);
        }

        return $this->periksa($skp, Skp::STATUS_SESUAI_EKINERJA, null, $pemeriksa, self::AKSI_PERIKSA_SESUAI);
    }

    public function kembalikanKeDraf(Skp $skp, string $catatan, User $pemeriksa): Skp
    {
        return $this->periksa($skp, Skp::STATUS_DRAF, $catatan, $pemeriksa, self::AKSI_PERIKSA_DRAF);
    }

    /**
     * FR-1.9: SKP berubah di tengah tahun (mutasi/perubahan jabatan). RHK, indikator, dan
     * ekspektasi perilaku disalin ke SKP versi berikutnya; SKP lama dinonaktifkan tetapi
     * tetap ada, sehingga penugasan yang sudah terkait rencana aksinya tidak terputus.
     */
    public function buatVersiBaru(Skp $lama): Skp
    {
        if (! $lama->is_aktif) {
            throw ValidationException::withMessages([
                'skp' => 'Versi baru hanya dapat dibuat dari SKP yang sedang aktif.',
            ]);
        }

        return DB::transaction(function () use ($lama): Skp {
            $lama->load(['rhk.indikator', 'ekspektasiPerilaku']);
            $lama->update(['is_aktif' => false]);

            $baru = Skp::create([
                'pegawai_id' => $lama->pegawai_id,
                'pejabat_penilai_id' => $lama->pegawai->pejabatPenilai()?->id ?? $lama->pejabat_penilai_id,
                'tahun' => $lama->tahun,
                'versi' => (int) Skp::withTrashed()->where('pegawai_id', $lama->pegawai_id)->where('tahun', $lama->tahun)->max('versi') + 1,
                'periode_mulai' => now()->max($lama->periode_mulai)->toDateString(),
                'periode_selesai' => $lama->periode_selesai,
            ]);

            foreach ($lama->rhk as $rhk) {
                $rhkBaru = $baru->rhk()->create($rhk->only(['urutan', 'jenis', 'teks_rhk', 'rhk_atasan_diintervensi']));
                $rhkBaru->indikator()->createMany(
                    $rhk->indikator->map->only(['aspek', 'teks_indikator', 'target'])->all(),
                );
            }

            $baru->ekspektasiPerilaku()->createMany(
                $lama->ekspektasiPerilaku->map(fn ($ekspektasi): array => [
                    'aspek' => $ekspektasi->aspek->value,
                    'ekspektasi' => $ekspektasi->ekspektasi,
                ])->all(),
            );

            return $baru;
        });
    }

    private function periksa(Skp $skp, string $status, ?string $catatan, User $pemeriksa, string $aksi): Skp
    {
        return DB::transaction(function () use ($skp, $status, $catatan, $pemeriksa, $aksi): Skp {
            $this->jejakAudit->rekamPerubahan(
                $skp,
                $aksi,
                ['status', 'catatan_pemeriksa'],
                function (Skp $model) use ($status, $catatan, $pemeriksa): void {
                    $waktu = now()->startOfSecond();

                    // updated_at disamakan dengan diperiksa_at agar Skp::tahap() tidak
                    // menganggap SKP "diubah setelah diperiksa".
                    $model->forceFill([
                        'status' => $status,
                        'catatan_pemeriksa' => $catatan,
                        'diperiksa_oleh' => $pemeriksa->id,
                        'diperiksa_at' => $waktu,
                        'updated_at' => $waktu,
                    ])->save();
                },
                $catatan,
                $pemeriksa,
            );

            return $skp;
        });
    }

    private function kembalikanKeDrafBilaPerlu(Skp $skp): void
    {
        if ($skp->sesuaiEkinerja()) {
            $skp->status = Skp::STATUS_DRAF;
            $skp->catatan_pemeriksa = 'Isi SKP diubah setelah diperiksa; perlu dicocokkan ulang dengan e-Kinerja.';
        }
    }
}
