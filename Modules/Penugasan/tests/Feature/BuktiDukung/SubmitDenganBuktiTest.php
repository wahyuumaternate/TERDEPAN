<?php

namespace Modules\Penugasan\Tests\Feature\BuktiDukung;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Models\PenugasanEviden;
use Tests\TestCase;

/**
 * FR-3.3 dan FR-3.4: syarat bukti dukung dan capaian kuantitas saat mengajukan Selesai.
 */
class SubmitDenganBuktiTest extends TestCase
{
    use MembuatTugasBuktiDukung, RefreshDatabase;

    private function tambahLink($tugas, $pegawai): void
    {
        PenugasanEviden::create([
            'penugasan_id' => $tugas->id,
            'jenis' => PenugasanEviden::JENIS_LINK,
            'url' => 'https://contoh.go.id',
            'judul' => 'Bukti',
            'created_by' => $pegawai->id,
        ]);
    }

    public function test_tanpa_bukti_422_dan_hanya_link_berhasil(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan);

        $this->actingAs($pegawai, 'sanctum')->postJson("/api/v1/penugasan/{$tugas->id}/submit")
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['bukti']]);

        $this->tambahLink($tugas, $pegawai);

        $this->actingAs($pegawai, 'sanctum')->postJson("/api/v1/penugasan/{$tugas->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');
    }

    public function test_target_tanpa_capaian_422_dan_capaian_tersimpan(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan, ['target_value' => 4, 'satuan' => 'laporan']);
        $this->tambahLink($tugas, $pegawai);

        $this->actingAs($pegawai)->postJson(route('penugasan.submit', $tugas->id))
            ->assertStatus(422)
            ->assertJsonPath('errors.capaian_kuantitas.0', 'Laporkan capaian kuantitas tugas ini (target 4 laporan).');

        $this->actingAs($pegawai)->postJson(route('penugasan.submit', $tugas->id), ['capaian_kuantitas' => -1])->assertStatus(422);

        $this->actingAs($pegawai)->postJson(route('penugasan.submit', $tugas->id), ['capaian_kuantitas' => 3])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertEquals(3, $tugas->fresh()->capaian_kuantitas);
    }

    public function test_bukan_pemilik_tetap_403_walau_capaian_kosong(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan, ['target_value' => 4]);

        $this->actingAs($atasan, 'sanctum')->postJson("/api/v1/penugasan/{$tugas->id}/submit")->assertForbidden();
    }

    public function test_kolektif_capaian_koordinator_berlaku_untuk_anggota(): void
    {
        $atasan = $this->buatAtasan();
        $koordinator = $this->buatPegawaiAsn($atasan);
        $anggota = $this->buatPegawaiAsn($atasan);
        [$tugasKoordinator, $tugasAnggota] = $this->grupKolektif($koordinator, $anggota, $atasan);
        $tugasKoordinator->update(['target_value' => 2]);
        $this->tambahLink($tugasKoordinator, $koordinator);

        $this->actingAs($koordinator, 'sanctum')->postJson("/api/v1/penugasan/{$tugasKoordinator->id}/submit", ['capaian_kuantitas' => 2])->assertOk();

        $this->assertSame('selesai', $tugasAnggota->fresh()->status);
        $this->assertEquals(2, $tugasAnggota->fresh()->capaian_kuantitas);
    }
}
