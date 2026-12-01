<?php

namespace Modules\Penugasan\Tests\Feature\BuktiDukung;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Tests\Feature\Kinerja\MembuatPegawaiKinerja;

/**
 * Data bersama test bukti dukung: tugas berjalan milik pegawai, dan grup kolektif.
 */
trait MembuatTugasBuktiDukung
{
    use MembuatPegawaiKinerja;

    protected function tugasBerjalan(User $pegawai, User $pemberi, array $atribut = []): Penugasan
    {
        return Penugasan::factory()->proses()->create([
            'pegawai_id' => $pegawai->id,
            'pemberi_tugas_id' => $pemberi->id,
            'jenis' => Penugasan::JENIS_TAMBAHAN,
            'target_value' => null,
            ...$atribut,
        ]);
    }

    /**
     * @return array{0: Penugasan, 1: Penugasan} koordinator, anggota
     */
    protected function grupKolektif(User $koordinator, User $anggota, User $pemberi): array
    {
        $grupId = (string) Str::uuid();

        return [
            $this->tugasBerjalan($koordinator, $pemberi, ['grup_id' => $grupId, 'mode_grup' => Penugasan::MODE_GRUP_KOLEKTIF, 'is_koordinator' => true]),
            $this->tugasBerjalan($anggota, $pemberi, ['grup_id' => $grupId, 'mode_grup' => Penugasan::MODE_GRUP_KOLEKTIF, 'is_koordinator' => false]),
        ];
    }
}
