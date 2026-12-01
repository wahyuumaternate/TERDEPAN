<?php

namespace Modules\Penugasan\Tests\Feature\Kinerja;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Models\JejakAudit;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Services\SkpService;
use Tests\TestCase;

class PeriksaSkpTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    public function test_pejabat_penilai_menandai_skp_sesuai_dan_tercatat_di_jejak_audit(): void
    {
        $atasan = $this->buatAtasan();
        $skp = $this->buatSkpLengkap($this->buatPegawaiAsn($atasan), sesuai: false);

        $this->actingAs($atasan)->post(route('kinerja.skp.periksa', $skp), ['hasil' => 'sesuai'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $skp->refresh();
        $this->assertSame(Skp::STATUS_SESUAI_EKINERJA, $skp->status);
        $this->assertSame($atasan->id, $skp->diperiksa_oleh);
        $this->assertNotNull($skp->diperiksa_at);

        $jejak = JejakAudit::sole();
        $this->assertSame(SkpService::AKSI_PERIKSA_SESUAI, $jejak->aksi);
        $this->assertSame(['status' => 'draf'], $jejak->nilai_lama);
        $this->assertSame(['status' => 'sesuai_ekinerja'], $jejak->nilai_baru);
        $this->assertSame($atasan->id, $jejak->user_id);
    }

    public function test_mengembalikan_ke_draf_wajib_catatan(): void
    {
        $atasan = $this->buatAtasan();
        $skp = $this->buatSkpLengkap($this->buatPegawaiAsn($atasan));

        $this->actingAs($atasan)->post(route('kinerja.skp.periksa', $skp), ['hasil' => 'draf'])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($atasan)->post(route('kinerja.skp.periksa', $skp), [
            'hasil' => 'draf',
            'catatan' => 'RHK 2 belum ada.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $skp->refresh();
        $this->assertSame(Skp::STATUS_DRAF, $skp->status);
        $this->assertSame('RHK 2 belum ada.', $skp->catatan_pemeriksa);
        $this->assertSame('RHK 2 belum ada.', JejakAudit::sole()->alasan);
    }

    public function test_skp_tanpa_rhk_tidak_bisa_ditandai_sesuai(): void
    {
        $atasan = $this->buatAtasan();
        $skp = Skp::factory()->milik($this->buatPegawaiAsn($atasan))->create();

        $this->actingAs($atasan)->post(route('kinerja.skp.periksa', $skp), ['hasil' => 'sesuai'])
            ->assertSessionHasErrors('hasil');

        $this->assertSame(Skp::STATUS_DRAF, $skp->refresh()->status);
    }

    public function test_hanya_pejabat_penilai_yang_bisa_memeriksa(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai, sesuai: false);
        $kaban = $this->buatAtasan('KABAN');

        foreach ([$pegawai, $kaban] as $user) {
            $this->actingAs($user)->post(route('kinerja.skp.periksa', $skp), ['hasil' => 'sesuai'])->assertForbidden();
        }

        $this->assertSame(Skp::STATUS_DRAF, $skp->refresh()->status);
    }

    public function test_form_pemeriksaan_hanya_tampil_untuk_pejabat_penilai(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai, sesuai: false);

        $this->actingAs($atasan)->get(route('kinerja.skp.show', $skp))->assertSee('Pemeriksaan SKP');
        $this->actingAs($pegawai)->get(route('kinerja.skp.show', $skp))->assertDontSee('Pemeriksaan SKP');
    }

    public function test_halaman_skp_bawahan_menampilkan_status_setiap_bawahan(): void
    {
        $atasan = $this->buatAtasan();
        $sudah = $this->buatPegawaiAsn($atasan);
        $belum = $this->buatPegawaiAsn($atasan);
        $this->buatSkpLengkap($sudah);

        $this->actingAs($atasan)->get(route('kinerja.skp-bawahan.index', ['tahun' => 2027]))
            ->assertOk()
            ->assertSeeInOrder([$sudah->nama, 'Sesuai e-Kinerja'])
            ->assertSee($belum->nama)
            ->assertSee('Belum dicatat');
    }

    public function test_halaman_skp_bawahan_ditolak_bagi_yang_tidak_punya_bawahan(): void
    {
        $this->actingAs($this->buatPegawaiAsn())->get(route('kinerja.skp-bawahan.index'))->assertForbidden();
    }
}
