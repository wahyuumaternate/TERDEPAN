<?php

namespace Modules\Penugasan\Tests\Feature\Verifikasi;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\Penugasan;
use Tests\TestCase;

/**
 * FR-4.6: Ditolak = status tidak_diterima, final.
 */
class VerifikasiDitolakTest extends TestCase
{
    use MembuatTugasVerifikasi, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPegawai();
    }

    public function test_ditolak_wajib_catatan_dan_final(): void
    {
        $tugas = $this->tugasSelesai(['target_value' => 2, 'capaian_kuantitas' => 2]);

        $this->verifikasi($tugas, ['hasil' => 'ditolak'])
            ->assertStatus(422)
            ->assertJsonPath('data.catatan.0', 'Alasan tugas tidak diterima wajib diisi.');

        $this->verifikasi($tugas, ['hasil' => 'ditolak', 'catatan' => 'Bukan dokumen yang diminta'])
            ->assertOk()
            ->assertJsonPath('data.kualitas', 'di_bawah_ekspektasi')
            ->assertJsonPath('data.kuantitas_tercapai', false);

        $tugas->refresh();
        $this->assertSame(Penugasan::STATUS_TIDAK_DITERIMA, $tugas->status);
        $this->assertSame(RatingEkspektasi::DiBawah, $tugas->kualitas);
        $this->assertFalse($tugas->kuantitas_tercapai);
        $this->assertTrue($tugas->terkunci());
        $this->assertNull($tugas->verifikasi_diterima_at);

        $this->verifikasi($tugas, ['hasil' => 'diterima'])->assertForbidden();
    }
}
