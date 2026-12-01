<?php

namespace Modules\Penugasan\Policies;

use App\Models\User;
use Modules\Penugasan\Models\BuktiDukungLink;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Services\PeriodeKinerja;

/**
 * Hak akses laporan bulanan (plan docs/plan/prd-kinerja/07 §4). Dipetakan untuk
 * LaporanBulanan (DTO), RealisasiTeks, dan BuktiDukungLink.
 */
class LaporanBulananPolicy
{
    private const JABATAN_PIMPINAN = ['KABAN', 'SEKBAN'];

    private const JABATAN_ADMIN = 'ADMIN';

    public function __construct(private readonly PeriodeKinerja $periode) {}

    /**
     * Pegawai sendiri, atasan langsungnya, pimpinan, atau admin.
     */
    public function view(User $user, User $pegawai): bool
    {
        return $user->is($pegawai)
            || $pegawai->profile?->atasan_langsung_id === $user->id
            || $this->pimpinanAtauAdmin($user);
    }

    /**
     * FR-7.3: hanya pegawai pemilik rencana aksi, selama periodenya belum dikunci.
     */
    public function sunting(User $user, RencanaAksi $rencanaAksi): bool
    {
        $pegawaiId = $rencanaAksi->rhk?->skp?->pegawai_id;

        return $pegawaiId === $user->id
            && ! $this->periode->terkunciUntuk($pegawaiId, $rencanaAksi->tahun, $rencanaAksi->bulan);
    }

    /**
     * BR-8 / K-6: link dapat dicabut oleh pegawai pemiliknya atau Admin.
     */
    public function cabut(User $user, BuktiDukungLink $link): bool
    {
        return $link->dicabut_at === null
            && ($user->id === $link->pegawai_id || $user->profile?->jabatan?->kode === self::JABATAN_ADMIN);
    }

    private function pimpinanAtauAdmin(User $user): bool
    {
        $kode = $user->profile?->jabatan?->kode;

        return in_array($kode, self::JABATAN_PIMPINAN, true) || $kode === self::JABATAN_ADMIN;
    }
}
