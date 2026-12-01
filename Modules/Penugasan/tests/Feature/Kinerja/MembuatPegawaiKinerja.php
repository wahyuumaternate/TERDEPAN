<?php

namespace Modules\Penugasan\Tests\Feature\Kinerja;

use App\Models\User;
use App\Models\UserProfile;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\RhkIndikator;
use Modules\Penugasan\Models\Skp;

/**
 * Pembuat data bersama untuk test fitur kinerja: atasan (pejabat penilai), pegawai ASN
 * bawahannya, dan SKP lengkap dengan RHK, indikator, dan rencana aksi.
 */
trait MembuatPegawaiKinerja
{
    protected function buatAtasan(string $kodeJabatan = 'KABID'): User
    {
        return UserProfile::factory()->berjabatan($kodeJabatan)->create()->user;
    }

    protected function buatPegawaiAsn(?User $atasan = null, string $status = 'PNS'): User
    {
        return UserProfile::factory()
            ->statusKepegawaian($status)
            ->atasan($atasan ?? $this->buatAtasan())
            ->create()
            ->user;
    }

    protected function buatSkpLengkap(User $pegawai, int $tahun = 2027, bool $sesuai = true): Skp
    {
        $factory = Skp::factory()->milik($pegawai)->untukTahun($tahun);
        $skp = ($sesuai ? $factory->sesuaiEkinerja() : $factory)->create();

        $rhk = Rhk::factory()->for($skp)->create(['urutan' => 1]);
        RhkIndikator::factory()->for($rhk)->create();

        return $skp->refresh();
    }

    protected function buatRencanaAksi(Skp $skp, int $bulan, array $atribut = []): RencanaAksi
    {
        return RencanaAksi::factory()
            ->for($skp->rhk()->first())
            ->untukBulan($skp->tahun, $bulan)
            ->create($atribut);
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataRhk(array $timpa = []): array
    {
        return array_merge([
            'jenis' => 'utama',
            'teks_rhk' => 'Tersusunnya dokumen RKPD yang berkualitas',
            'rhk_atasan_diintervensi' => null,
            'indikator' => [
                ['aspek' => 'kuantitas', 'teks_indikator' => 'Jumlah dokumen RKPD', 'target' => '1 dokumen'],
            ],
        ], $timpa);
    }
}
