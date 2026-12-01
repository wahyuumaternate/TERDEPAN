<?php

namespace Modules\Penugasan\Policies;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\Skp;

/**
 * Hak akses SKP (plan docs/plan/prd-kinerja/01 §4). Isi SKP hanya diubah pemiliknya;
 * pemeriksaan "sesuai e-Kinerja" hanya oleh pejabat penilai yang tercatat di SKP.
 */
class SkpPolicy
{
    private const JABATAN_PIMPINAN = ['KABAN', 'SEKBAN'];

    private const JABATAN_ADMIN = 'ADMIN';

    /**
     * Membuka menu "SKP Saya".
     */
    public function viewAny(User $user): bool
    {
        return $user->isAsn();
    }

    public function create(User $user): bool
    {
        return $user->isAsn();
    }

    public function view(User $user, Skp $skp): bool
    {
        $kodeJabatan = $user->profile?->jabatan?->kode;

        return $user->id === $skp->pegawai_id
            || $user->id === $skp->pejabat_penilai_id
            || in_array($kodeJabatan, self::JABATAN_PIMPINAN, true)
            || $kodeJabatan === self::JABATAN_ADMIN;
    }

    /**
     * Mengubah isi SKP: periode, RHK, indikator, ekspektasi perilaku.
     */
    public function update(User $user, Skp $skp): bool
    {
        return $user->id === $skp->pegawai_id && $skp->is_aktif;
    }

    public function kelolaRencanaAksi(User $user, Skp $skp): bool
    {
        return $user->id === $skp->pegawai_id && $skp->is_aktif;
    }

    public function buatVersiBaru(User $user, Skp $skp): bool
    {
        return $user->id === $skp->pegawai_id && $skp->is_aktif;
    }

    public function periksa(User $user, Skp $skp): bool
    {
        return $user->id === $skp->pejabat_penilai_id && $skp->is_aktif;
    }

    /**
     * Melihat rencana aksi seorang pegawai untuk dikaitkan ke penugasan: pegawai itu
     * sendiri (tugas mandiri), atasan langsungnya, atau yang berwenang memberinya tugas.
     */
    public function lihatRencanaAksiPegawai(User $user, User $pegawai): bool
    {
        return $user->is($pegawai)
            || $pegawai->profile?->atasan_langsung_id === $user->id
            || Gate::forUser($user)->allows('assignTo', [Penugasan::class, $pegawai]);
    }

    /**
     * Membuka menu "SKP Bawahan".
     */
    public function lihatSkpBawahan(User $user): bool
    {
        return $user->bawahanAsnLangsung()->exists();
    }
}
