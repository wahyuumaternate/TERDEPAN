<?php

namespace Modules\Penugasan\Tests\Feature\Kinerja;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Models\SkpEkspektasiPerilaku;
use Tests\TestCase;

class SkpVersiDanEkspektasiTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    public function test_menyimpan_menimpa_dan_menghapus_ekspektasi_perilaku(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->put(route('kinerja.skp.ekspektasi-perilaku', $skp), [
            'ekspektasi' => ['kolaboratif' => 'Aktif berkoordinasi lintas bidang', 'loyal' => 'Menjaga rahasia jabatan'],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($pegawai)->put(route('kinerja.skp.ekspektasi-perilaku', $skp), [
            'ekspektasi' => ['kolaboratif' => 'Diperbarui', 'loyal' => null],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $ekspektasi = $skp->ekspektasiPerilaku()->get();
        $this->assertCount(1, $ekspektasi);
        $this->assertSame(AspekBerakhlak::Kolaboratif, $ekspektasi->first()->aspek);
        $this->assertSame('Diperbarui', $ekspektasi->first()->ekspektasi);
        $this->assertSame(Skp::STATUS_DRAF, $skp->refresh()->status);
    }

    public function test_aspek_yang_tidak_dikenal_ditolak(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->put(route('kinerja.skp.ekspektasi-perilaku', $skp), [
            'ekspektasi' => ['jujur' => 'Aspek bukan BerAKHLAK'],
        ])->assertSessionHasErrors('ekspektasi');
    }

    public function test_versi_baru_menyalin_rhk_dan_menonaktifkan_versi_lama(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $lama = $this->buatSkpLengkap($pegawai);
        SkpEkspektasiPerilaku::factory()->for($lama)->create(['aspek' => AspekBerakhlak::Adaptif, 'ekspektasi' => 'Cepat beradaptasi']);
        $rencanaAksiLama = $this->buatRencanaAksi($lama, 2);

        $response = $this->actingAs($pegawai)->post(route('kinerja.skp.versi-baru', $lama));

        $baru = Skp::query()->where('versi', 2)->firstOrFail();
        $response->assertRedirect(route('kinerja.skp.show', $baru));

        $this->assertFalse($lama->refresh()->is_aktif);
        $this->assertTrue($baru->is_aktif);
        $this->assertSame(Skp::STATUS_DRAF, $baru->status);
        $this->assertSame($lama->rhk->first()->teks_rhk, $baru->rhk()->first()->teks_rhk);
        $this->assertSame(1, $baru->rhk()->first()->indikator()->count());
        $this->assertSame('Cepat beradaptasi', $baru->ekspektasiPerilaku()->value('ekspektasi'));
        $this->assertSame($lama->rhk->first()->id, $rencanaAksiLama->refresh()->rhk_id);
        $this->assertSame(1, RencanaAksi::count());
    }

    public function test_versi_baru_hanya_dari_skp_aktif_milik_sendiri(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($atasan)->post(route('kinerja.skp.versi-baru', $skp))->assertForbidden();

        $skp->update(['is_aktif' => false]);
        $this->actingAs($pegawai)->post(route('kinerja.skp.versi-baru', $skp))->assertForbidden();
    }
}
