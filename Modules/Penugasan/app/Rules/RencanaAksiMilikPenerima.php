<?php

namespace Modules\Penugasan\Rules;

use App\Models\User;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Services\PeriodeKinerja;

/**
 * Plan E2 §3.4: rencana aksi yang dikaitkan ke penugasan harus milik SKP aktif dan
 * sesuai e-Kinerja milik penerima, berada di bulan deadline, dan jenis RHK-nya cocok
 * dengan jenis tugas (pokok → RHK utama, tambahan → RHK tambahan).
 */
class RencanaAksiMilikPenerima implements ValidationRule
{
    public function __construct(
        private readonly ?User $penerima,
        private readonly ?DateTimeInterface $deadline,
        private readonly ?string $jenisTugas,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $pesan = $this->periksa((string) $value);

        if ($pesan !== null) {
            $fail($pesan);
        }
    }

    /**
     * Pesan kesalahan, atau null bila rencana aksi boleh dikaitkan.
     */
    public function periksa(string $rencanaAksiId): ?string
    {
        if ($this->penerima === null || $this->deadline === null) {
            return null;
        }

        if (! $this->penerima->isAsn()) {
            return 'Penerima bukan ASN, tugas tidak perlu dikaitkan ke rencana aksi.';
        }

        $rencanaAksi = RencanaAksi::query()->with('rhk.skp')->find($rencanaAksiId);
        $skp = $rencanaAksi?->rhk?->skp;

        if ($skp === null || $skp->pegawai_id !== $this->penerima->id) {
            return 'Rencana aksi tidak ditemukan pada SKP penerima tugas.';
        }

        if (! $skp->is_aktif || ! $skp->sesuaiEkinerja()) {
            return 'SKP penerima belum ditandai sesuai e-Kinerja atau sudah tidak aktif.';
        }

        $periode = app(PeriodeKinerja::class)->periodeDari($this->deadline);

        if ($rencanaAksi->tahun !== $periode['tahun'] || $rencanaAksi->bulan !== $periode['bulan']) {
            return 'Rencana aksi harus berada di bulan deadline tugas.';
        }

        if ($this->jenisTugas === Penugasan::JENIS_POKOK && $rencanaAksi->rhk->jenis !== Rhk::JENIS_UTAMA) {
            return 'Tugas pokok harus dikaitkan ke rencana aksi dari RHK utama.';
        }

        if ($this->jenisTugas === Penugasan::JENIS_TAMBAHAN && $rencanaAksi->rhk->jenis !== Rhk::JENIS_TAMBAHAN) {
            return 'Tugas tambahan hanya bisa dikaitkan ke rencana aksi dari RHK tambahan.';
        }

        return null;
    }
}
