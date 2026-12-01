<?php

namespace Modules\Penugasan\Policies;

use App\Models\User;

/**
 * Hak akses umpan balik perilaku (plan docs/plan/prd-kinerja/05 §4). Hanya pejabat penilai
 * (atasan langsung) yang mengisi, untuk bawahan ASN yang masih dinilai. Kunci periode
 * dan akses pegawai setelah penilaian ditetapkan menyusul di E6.
 */
class UmpanBalikPerilakuPolicy
{
    private const JABATAN_PIMPINAN = ['KABAN', 'SEKBAN'];

    private const JABATAN_ADMIN = 'ADMIN';

    public function kelola(User $user, User $pegawai): bool
    {
        return $user->bawahanAsnLangsung()->whereKey($pegawai->id)->exists();
    }

    public function view(User $user, User $pegawai): bool
    {
        $kodeJabatan = $user->profile?->jabatan?->kode;

        return $pegawai->isAsn() && (
            $this->kelola($user, $pegawai)
            || in_array($kodeJabatan, self::JABATAN_PIMPINAN, true)
            || $kodeJabatan === self::JABATAN_ADMIN
        );
    }
}
