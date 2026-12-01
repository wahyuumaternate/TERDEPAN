<?php

namespace Modules\Penugasan\Http\Requests\Kinerja;

use App\Models\User;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Services\PenilaianPeriodikService;

/**
 * Form Request penilaian periodik: penilaian dari rute {pegawai}/{tahun}/{bulan} dan otorisasi
 * sebelum validasi, sehingga bukan-penilai mendapat 403, bukan 422.
 */
trait MenemukanPenilaianDariRute
{
    private ?PenilaianPeriodik $penilaianDariRute = null;

    public function penilaian(): PenilaianPeriodik
    {
        if ($this->penilaianDariRute !== null) {
            return $this->penilaianDariRute;
        }

        $pegawai = $this->route('pegawai');
        $pegawai = $pegawai instanceof User ? $pegawai : User::query()->findOrFail($pegawai);
        abort_unless(app(PenilaianPeriodikService::class)->dinilai($pegawai), 404);

        return $this->penilaianDariRute = app(PenilaianPeriodikService::class)
            ->temukanAtauBaru($pegawai, (int) $this->route('tahun'), (int) $this->route('bulan'));
    }

    protected function bolehMelakukan(string $ability): bool
    {
        return $this->user()->can($ability, $this->penilaian());
    }
}
