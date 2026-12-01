<?php

namespace Modules\Penugasan\Tests\Feature\Verifikasi;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Models\Penugasan;
use Tests\TestCase;

class VerifikasiOtorisasiTest extends TestCase
{
    use MembuatTugasVerifikasi, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPegawai();
    }

    public function test_bukan_pemberi_tugas_403(): void
    {
        $tugas = $this->tugasSelesai();

        $this->verifikasi($tugas, ['hasil' => 'diterima'], $this->buatAtasan())->assertForbidden();
        $this->verifikasi($tugas, ['hasil' => 'diterima'], $this->pegawai)->assertForbidden();
    }

    public function test_status_bukan_selesai_403(): void
    {
        $tugas = $this->tugasSelesai(['status' => Penugasan::STATUS_PROSES]);

        $this->verifikasi($tugas, ['hasil' => 'diterima'])->assertForbidden();
    }

    public function test_anggota_kolektif_non_koordinator_403(): void
    {
        [, $anggota] = $this->grup(Penugasan::MODE_GRUP_KOLEKTIF);

        $this->verifikasi($anggota, ['hasil' => 'diterima'])->assertForbidden();
    }

    public function test_tidak_ditemukan_404(): void
    {
        $this->actingAs($this->atasan, 'sanctum')
            ->postJson('/api/v1/penugasan/00000000-0000-0000-0000-000000000000/verifikasi', ['hasil' => 'diterima'])
            ->assertNotFound();
    }
}
