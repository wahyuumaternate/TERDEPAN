<?php

namespace Modules\Penugasan\Policies;

use App\Models\User;
use Modules\Penugasan\Models\PenilaianPeriodik;

/**
 * Hak akses penilaian periodik (plan docs/plan/prd-kinerja/06 §5). Penetapan oleh pejabat
 * penilai saat ini (atasan langsung) selama periode belum dikunci; buka kunci hanya Admin.
 */
class PenilaianPeriodikPolicy
{
    private const JABATAN_PIMPINAN = ['KABAN', 'SEKBAN'];

    private const JABATAN_ADMIN = 'ADMIN';

    /**
     * Membuka menu "Penilaian Bawahan".
     */
    public function viewAny(User $user): bool
    {
        return $user->bawahanAsnLangsung()->exists();
    }

    /**
     * Membuka menu "Penilaian Saya".
     */
    public function viewOwn(User $user): bool
    {
        return $user->isAsn() && $user->profile?->atasan_langsung_id !== null;
    }

    public function view(User $user, PenilaianPeriodik $penilaian): bool
    {
        if ($user->id === $penilaian->pegawai_id) {
            return $penilaian->sudahDitetapkan();
        }

        $kodeJabatan = $user->profile?->jabatan?->kode;

        return $user->id === $penilaian->penilai_id
            || $user->bawahanAsnLangsung()->whereKey($penilaian->pegawai_id)->exists()
            || in_array($kodeJabatan, self::JABATAN_PIMPINAN, true)
            || $kodeJabatan === self::JABATAN_ADMIN;
    }

    public function tetapkan(User $user, PenilaianPeriodik $penilaian): bool
    {
        return $penilaian->bisaDitetapkanOleh($user);
    }

    public function simpanUmpanBalikRhk(User $user, PenilaianPeriodik $penilaian): bool
    {
        return $penilaian->bisaDitetapkanOleh($user);
    }

    public function bukaKunci(User $user, PenilaianPeriodik $penilaian): bool
    {
        return $penilaian->terkunci() && $user->profile?->jabatan?->kode === self::JABATAN_ADMIN;
    }

    /**
     * FR-6.11: Kaban, Sekban, dan Admin melihat semua bidang; Kabid hanya bidangnya.
     */
    public function lihatRekapPimpinan(User $user): bool
    {
        return in_array($user->profile?->jabatan?->kode, [...self::JABATAN_PIMPINAN, self::JABATAN_ADMIN, 'KABID'], true);
    }

    public function lihatSemuaBidang(User $user): bool
    {
        return in_array($user->profile?->jabatan?->kode, [...self::JABATAN_PIMPINAN, self::JABATAN_ADMIN], true);
    }
}
