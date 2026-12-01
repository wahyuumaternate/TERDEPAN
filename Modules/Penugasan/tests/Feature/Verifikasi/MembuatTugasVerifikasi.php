<?php

namespace Modules\Penugasan\Tests\Feature\Verifikasi;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Tests\Feature\Kinerja\MembuatPegawaiKinerja;

/**
 * Data bersama test verifikasi: tugas Selesai yang menunggu verifikasi pemberi tugas.
 */
trait MembuatTugasVerifikasi
{
    use MembuatPegawaiKinerja;

    protected User $atasan;

    protected User $pegawai;

    protected function siapkanPegawai(): void
    {
        $this->atasan = $this->buatAtasan();
        $this->pegawai = $this->buatPegawaiAsn($this->atasan);
    }

    protected function tugasSelesai(array $atribut = [], ?User $pegawai = null): Penugasan
    {
        return Penugasan::factory()->selesai()->create([
            'pegawai_id' => ($pegawai ?? $this->pegawai)->id,
            'pemberi_tugas_id' => $this->atasan->id,
            'jenis' => Penugasan::JENIS_TAMBAHAN,
            'target_value' => null,
            ...$atribut,
        ]);
    }

    protected function verifikasi(Penugasan $tugas, array $data, ?User $oleh = null)
    {
        return $this->actingAs($oleh ?? $this->atasan, 'sanctum')->postJson("/api/v1/penugasan/{$tugas->id}/verifikasi", $data);
    }

    /**
     * @return array{0: Penugasan, 1: Penugasan}
     */
    protected function grup(string $mode): array
    {
        $grupId = (string) Str::uuid();
        $anggota = $this->buatPegawaiAsn($this->atasan);

        return [
            $this->tugasSelesai(['grup_id' => $grupId, 'mode_grup' => $mode, 'is_koordinator' => $mode === Penugasan::MODE_GRUP_KOLEKTIF]),
            $this->tugasSelesai(['grup_id' => $grupId, 'mode_grup' => $mode, 'is_koordinator' => false], $anggota),
        ];
    }
}
