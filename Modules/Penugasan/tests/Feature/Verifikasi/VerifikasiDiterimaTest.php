<?php

namespace Modules\Penugasan\Tests\Feature\Verifikasi;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Tests\TestCase;

/**
 * FR-4.1, FR-4.3, FR-4.4, FR-4.7.
 */
class VerifikasiDiterimaTest extends TestCase
{
    use MembuatTugasVerifikasi, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPegawai();
    }

    public function test_satu_klik_tanpa_kualitas_berarti_sesuai(): void
    {
        $tugas = $this->tugasSelesai();

        $this->verifikasi($tugas, ['hasil' => 'diterima'])->assertOk()->assertJsonPath('data.kualitas', 'sesuai_ekspektasi');

        $tugas->refresh();
        $this->assertSame(RatingEkspektasi::Sesuai, $tugas->kualitas);
        $this->assertNotNull($tugas->verifikasi_diterima_at);
        $this->assertTrue($tugas->terkunci());
        $this->assertSame('Diterima', $tugas->statusLabel());
    }

    public function test_kualitas_selain_sesuai_wajib_catatan(): void
    {
        $tugas = $this->tugasSelesai();

        $this->verifikasi($tugas, ['hasil' => 'diterima', 'kualitas' => 'di_atas_ekspektasi'])
            ->assertStatus(422)
            ->assertJsonPath('data.catatan.0', 'Catatan wajib diisi bila kualitas bukan Sesuai Ekspektasi.');

        $this->verifikasi($tugas, ['hasil' => 'diterima', 'kualitas' => 'di_bawah_ekspektasi', 'catatan' => 'Format belum standar'])->assertOk();
        $this->assertSame(RatingEkspektasi::DiBawah, $tugas->fresh()->kualitas);
    }

    public function test_hasil_dan_kualitas_tidak_dikenal_422(): void
    {
        $tugas = $this->tugasSelesai();

        $this->verifikasi($tugas, ['hasil' => 'dinilai'])->assertStatus(422)->assertJsonStructure(['data' => ['hasil']]);
        $this->verifikasi($tugas, ['hasil' => 'diterima', 'kualitas' => 'luar_biasa', 'catatan' => 'x'])->assertStatus(422);
    }

    public function test_kuantitas_tercapai_tidak_tercapai_dan_tanpa_target(): void
    {
        $tercapai = $this->tugasSelesai(['target_value' => 4, 'capaian_kuantitas' => 4]);
        $kurang = $this->tugasSelesai(['target_value' => 4, 'capaian_kuantitas' => 3]);
        $tanpaTarget = $this->tugasSelesai();

        foreach ([$tercapai, $kurang, $tanpaTarget] as $tugas) {
            $this->verifikasi($tugas, ['hasil' => 'diterima'])->assertOk();
        }

        $this->assertTrue($tercapai->fresh()->kuantitas_tercapai);
        $this->assertFalse($kurang->fresh()->kuantitas_tercapai);
        $this->assertTrue($tanpaTarget->fresh()->kuantitas_tercapai);
    }

    public function test_tugas_diterima_terkunci(): void
    {
        $tugas = $this->tugasSelesai();
        $this->verifikasi($tugas, ['hasil' => 'diterima'])->assertOk();

        $this->verifikasi($tugas, ['hasil' => 'revisi', 'catatan' => 'x', 'deadline_revisi' => now()->addDay()->toDateString()])->assertForbidden();
        $this->actingAs($this->atasan, 'sanctum')->putJson("/api/v1/penugasan/{$tugas->id}", ['nama_tugas' => 'Ubah'])->assertForbidden();
        $this->actingAs($this->pegawai, 'sanctum')
            ->postJson("/api/v1/penugasan/{$tugas->id}/bukti-dukung/link", ['url' => 'https://contoh.go.id', 'judul' => 'x'])
            ->assertForbidden();
        $this->actingAs($this->pegawai, 'sanctum')->postJson("/api/v1/penugasan/{$tugas->id}/submit")->assertForbidden();
    }
}
