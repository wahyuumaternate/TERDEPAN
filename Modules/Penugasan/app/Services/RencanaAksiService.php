<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Penugasan\Jobs\HitungRekapPegawaiJob;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;

/**
 * Rencana aksi bulanan per RHK (PRD FR-1.6, FR-1.7). Rencana aksi bulan N hanya
 * bisa diisi/diubah sampai batas tanggal di bulan N (PeriodeKinerja::batasIsiRencanaAksi).
 */
class RencanaAksiService
{
    public function __construct(private readonly PeriodeKinerja $periode) {}

    /**
     * @param  array{bulan: int, uraian: string, target_kuantitas?: float|string|null, satuan?: string|null}  $data
     */
    public function simpan(Rhk $rhk, array $data): RencanaAksi
    {
        $skp = $rhk->skp;
        $bulan = (int) $data['bulan'];

        $this->pastikanBisaDiubah($skp, $bulan);

        $rencanaAksi = $rhk->rencanaAksi()->create([
            'tahun' => $skp->tahun,
            'bulan' => $bulan,
            'uraian' => $data['uraian'],
            'target_kuantitas' => $data['target_kuantitas'] ?? null,
            'satuan' => $data['satuan'] ?? null,
        ]);

        HitungRekapPegawaiJob::dispatch($skp->pegawai_id, $skp->tahun, $bulan);

        return $rencanaAksi;
    }

    /**
     * @param  array{uraian: string, target_kuantitas?: float|string|null, satuan?: string|null}  $data
     */
    public function perbarui(RencanaAksi $rencanaAksi, array $data): RencanaAksi
    {
        $this->pastikanBisaDiubah($rencanaAksi->rhk->skp, $rencanaAksi->bulan);

        $rencanaAksi->update([
            'uraian' => $data['uraian'],
            'target_kuantitas' => $data['target_kuantitas'] ?? null,
            'satuan' => $data['satuan'] ?? null,
        ]);

        return $rencanaAksi;
    }

    public function hapus(RencanaAksi $rencanaAksi): void
    {
        $this->pastikanBisaDiubah($rencanaAksi->rhk->skp, $rencanaAksi->bulan);

        if ($rencanaAksi->penugasan()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'bulan' => 'Rencana aksi ini tidak dapat dihapus karena sudah dikaitkan ke penugasan.',
            ]);
        }

        $rencanaAksi->delete();

        HitungRekapPegawaiJob::dispatch($rencanaAksi->rhk->skp->pegawai_id, $rencanaAksi->tahun, $rencanaAksi->bulan);
    }

    /**
     * FR-1.7: salin rencana aksi bulan sebelumnya ke bulan tujuan untuk setiap RHK
     * yang belum punya rencana aksi di bulan tujuan (yang sudah ada tidak ditimpa).
     *
     * @return Collection<int, RencanaAksi> rencana aksi yang baru dibuat
     */
    public function salinDariBulanSebelumnya(Skp $skp, int $bulan): Collection
    {
        if ($bulan <= 1) {
            throw ValidationException::withMessages([
                'bulan' => 'Rencana aksi Januari tidak dapat disalin dari bulan sebelumnya karena berada di SKP tahun lalu.',
            ]);
        }

        $this->pastikanBisaDiubah($skp, $bulan);

        return DB::transaction(function () use ($skp, $bulan): Collection {
            $dibuat = new Collection;

            $skp->rhk()->with(['rencanaAksi' => fn ($query) => $query->whereIn('bulan', [$bulan - 1, $bulan])])
                ->get()
                ->each(function (Rhk $rhk) use ($skp, $bulan, $dibuat): void {
                    if ($rhk->rencanaAksi->contains('bulan', $bulan)) {
                        return;
                    }

                    $rhk->rencanaAksi->where('bulan', $bulan - 1)->each(
                        fn (RencanaAksi $sumber) => $dibuat->push($rhk->rencanaAksi()->create([
                            'tahun' => $skp->tahun,
                            'bulan' => $bulan,
                            'uraian' => $sumber->uraian,
                            'target_kuantitas' => $sumber->target_kuantitas,
                            'satuan' => $sumber->satuan,
                        ])),
                    );
                });

            return $dibuat;
        });
    }

    /**
     * Rencana aksi penerima tugas pada bulan tertentu yang boleh dikaitkan ke penugasan
     * (SKP aktif dan sudah sesuai e-Kinerja), dikelompokkan sesuai urutan RHK.
     *
     * @return Collection<int, RencanaAksi>
     */
    public function daftarUntukPenerima(User $pegawai, int $tahun, int $bulan): Collection
    {
        return RencanaAksi::query()
            ->milikPegawai($pegawai->id)
            ->untukPeriode($tahun, $bulan)
            ->with('rhk:id,skp_id,urutan,jenis,teks_rhk')
            ->get()
            ->sortBy(fn (RencanaAksi $rencanaAksi): string => sprintf('%05d-%s', $rencanaAksi->rhk->urutan, $rencanaAksi->created_at))
            ->values();
    }

    public function bisaDiubah(Skp $skp, int $bulan): bool
    {
        return $skp->is_aktif && now()->lessThanOrEqualTo($this->periode->batasIsiRencanaAksi($skp->tahun, $bulan));
    }

    private function pastikanBisaDiubah(Skp $skp, int $bulan): void
    {
        if (! $skp->is_aktif) {
            throw ValidationException::withMessages([
                'bulan' => 'SKP ini sudah tidak aktif (ada versi yang lebih baru).',
            ]);
        }

        if (! $this->bisaDiubah($skp, $bulan)) {
            $batas = $this->periode->batasIsiRencanaAksi($skp->tahun, $bulan)->locale('id')->translatedFormat('j F Y H.i');

            throw ValidationException::withMessages([
                'bulan' => "Rencana aksi bulan ini hanya dapat diisi atau diubah sampai {$batas} WIT.",
            ]);
        }
    }
}
