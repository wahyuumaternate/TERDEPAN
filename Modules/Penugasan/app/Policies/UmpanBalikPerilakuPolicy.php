<?php

namespace Modules\Penugasan\Policies;

use App\Models\User;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Services\PeriodeKinerja;

/**
 * Hak akses umpan balik perilaku (plan docs/plan/prd-kinerja/05 §4). Hanya pejabat penilai
 * (atasan langsung) yang mengisi, untuk bawahan ASN yang masih dinilai, selama periode
 * belum dikunci (BR-10). Pegawai melihat miliknya setelah penilaian ditetapkan (FR-6.9).
 */
class UmpanBalikPerilakuPolicy
{
    private const JABATAN_PIMPINAN = ['KABAN', 'SEKBAN'];

    private const JABATAN_ADMIN = 'ADMIN';

    public function __construct(private readonly PeriodeKinerja $periode) {}

    public function kelola(User $user, User $pegawai, ?int $tahun = null, ?int $bulan = null): bool
    {
        if ($tahun !== null && $bulan !== null && $this->periode->terkunciUntuk($pegawai, $tahun, $bulan)) {
            return false;
        }

        return $user->bawahanAsnLangsung()->whereKey($pegawai->id)->exists();
    }

    public function view(User $user, User $pegawai, ?int $tahun = null, ?int $bulan = null): bool
    {
        if (! $pegawai->isAsn()) {
            return false;
        }

        if ($user->is($pegawai)) {
            return $tahun !== null && $bulan !== null && PenilaianPeriodik::query()
                ->where('pegawai_id', $pegawai->id)
                ->untukPeriode($tahun, $bulan)
                ->whereNotNull('rating_hasil_kerja')
                ->whereIn('status', [PenilaianPeriodik::STATUS_DITETAPKAN, PenilaianPeriodik::STATUS_DIKUNCI])
                ->exists();
        }

        $kodeJabatan = $user->profile?->jabatan?->kode;

        return $user->bawahanAsnLangsung()->whereKey($pegawai->id)->exists()
            || in_array($kodeJabatan, self::JABATAN_PIMPINAN, true)
            || $kodeJabatan === self::JABATAN_ADMIN;
    }
}
