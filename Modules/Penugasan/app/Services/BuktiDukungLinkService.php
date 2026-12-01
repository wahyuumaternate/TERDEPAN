<?php

namespace Modules\Penugasan\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Penugasan\Models\BuktiDukungLink;
use Modules\Penugasan\Models\PenugasanEviden;

/**
 * Link bukti dukung per RHK per bulan (PRD FR-7.4, BR-8): halaman publik bertoken tanpa
 * login yang dapat dicabut. Isinya bukti dukung tugas Diterima pada RHK & bulan itu,
 * kecuali yang ditandai internal.
 */
class BuktiDukungLinkService
{
    public function __construct(private readonly PeriodeKinerja $periode) {}

    public function dapatkanAtauBuat(User $pegawai, ?string $rhkId, int $tahun, int $bulan, User $pembuat): BuktiDukungLink
    {
        return BuktiDukungLink::query()->aktif()->firstOrCreate(
            ['pegawai_id' => $pegawai->id, 'rhk_id' => $rhkId, 'tahun' => $tahun, 'bulan' => $bulan],
            ['token' => Str::random(48), 'dibuat_oleh' => $pembuat->id],
        );
    }

    public function cabut(BuktiDukungLink $link, User $actor): void
    {
        $link->forceFill(['dicabut_at' => now(), 'dicabut_oleh' => $actor->id])->save();
    }

    public function temukanAktif(string $token): ?BuktiDukungLink
    {
        return BuktiDukungLink::query()->aktif()->where('token', $token)->with(['pegawai.profile.jabatan:id,nama', 'rhk:id,teks_rhk'])->first();
    }

    /**
     * @return Collection<int, PenugasanEviden>
     */
    public function isiHalaman(BuktiDukungLink $link): Collection
    {
        [$awal, $akhir] = $this->periode->rentang($link->tahun, $link->bulan);

        return PenugasanEviden::query()
            ->where('is_internal', false)
            ->whereHas('penugasan', fn (Builder $tugas) => $tugas
                ->where('pegawai_id', $link->pegawai_id)
                ->whereBetween('deadline_terbaru', [$awal, $akhir])
                ->whereNotNull('verifikasi_diterima_at')
                ->when(
                    $link->rhk_id === null,
                    fn (Builder $query) => $query->whereNull('rencana_aksi_id'),
                    fn (Builder $query) => $query->whereHas('rencanaAksi', fn (Builder $ra) => $ra->where('rhk_id', $link->rhk_id)),
                ))
            ->with(['file:id,name,original_name,extension,size,disk,storage_path', 'penugasan:id,nama_tugas,deadline_terbaru'])
            ->orderBy('created_at')
            ->get();
    }
}
