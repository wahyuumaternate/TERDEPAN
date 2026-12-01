<?php

namespace Modules\Penugasan\Tests\Feature\Kinerja;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Penugasan\Models\Skp;
use Tests\TestCase;

class SkpTahapDanTampilanTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_tahap_skp_mengikuti_alur_pemeriksaan(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-02-01 09:00:00', 'Asia/Jayapura'));
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = Skp::factory()->milik($pegawai)->create();

        $this->assertSame('belum_ada_rhk', $skp->tahap());

        $this->actingAs($pegawai)->post(route('kinerja.rhk.store', $skp), $this->dataRhk())->assertRedirect();
        $this->assertSame('menunggu', $skp->refresh()->tahap());
        $this->assertTrue($skp->perluDiperiksa());

        Carbon::setTestNow(Carbon::parse('2027-02-02 09:00:00', 'Asia/Jayapura'));
        $this->actingAs($atasan)->post(route('kinerja.skp.periksa', $skp), ['hasil' => 'draf', 'catatan' => 'Perbaiki target'])->assertRedirect();
        $this->assertSame('dikembalikan', $skp->refresh()->tahap());
        $this->assertFalse($skp->perluDiperiksa());

        Carbon::setTestNow(Carbon::parse('2027-02-03 09:00:00', 'Asia/Jayapura'));
        $this->actingAs($pegawai)->put(route('kinerja.rhk.update', $skp->rhk()->first()), $this->dataRhk(['teks_rhk' => 'Diperbaiki']))->assertRedirect();
        $this->assertSame('diperbarui', $skp->refresh()->tahap());
        $this->assertTrue($skp->perluDiperiksa());

        $this->actingAs($atasan)->post(route('kinerja.skp.periksa', $skp), ['hasil' => 'sesuai'])->assertRedirect();
        $this->assertSame('sesuai', $skp->refresh()->tahap());
        $this->assertSame('Sesuai e-Kinerja', $skp->tahapTampilan()['label']);
    }

    public function test_skp_bawahan_diurutkan_yang_perlu_diperiksa_lebih_dulu_dengan_ringkasan(): void
    {
        $atasan = $this->buatAtasan();
        $sesuai = $this->buatPegawaiAsn($atasan);
        $menunggu = $this->buatPegawaiAsn($atasan);
        $belumDicatat = $this->buatPegawaiAsn($atasan);
        $this->buatSkpLengkap($sesuai);
        $this->buatSkpLengkap($menunggu, sesuai: false);

        $this->actingAs($atasan)->get(route('kinerja.skp-bawahan.index', ['tahun' => 2027]))
            ->assertOk()
            ->assertSeeInOrder([$menunggu->nama, 'Menunggu pemeriksaan', 'Periksa', $belumDicatat->nama, 'Belum dicatat', $sesuai->nama, 'Sesuai e-Kinerja'])
            ->assertSeeInOrder(['1', 'Perlu Anda periksa', '1', 'Menunggu pegawai', '1', 'Sesuai e-Kinerja']);
    }

    public function test_tab_bawaan_rencana_aksi_untuk_pemilik_skp_sesuai_dan_rhk_untuk_pemeriksa(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->get(route('kinerja.skp.show', $skp))
            ->assertSee('id="tab-rencana-aksi" role="tabpanel"', false)
            ->assertSee('tab-pane fade show active" id="tab-rencana-aksi"', false);

        $this->actingAs($atasan)->get(route('kinerja.skp.show', $skp))
            ->assertSee('tab-pane fade show active" id="tab-rhk"', false);

        $this->actingAs($pegawai)->get(route('kinerja.skp.show', [$skp, 'tab' => 'perilaku']))
            ->assertSee('tab-pane fade show active" id="tab-perilaku"', false);
    }

    public function test_form_catat_skp_hanya_menawarkan_tahun_yang_belum_punya_skp(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-02-01 09:00:00', 'Asia/Jayapura'));
        $pegawai = $this->buatPegawaiAsn();

        $this->actingAs($pegawai)->get(route('kinerja.skp.index'))
            ->assertSee('Belum ada SKP 2027')
            ->assertSee('<option value="2027"', false)
            ->assertSee('<option value="2028"', false);

        $this->buatSkpLengkap($pegawai, 2027);

        $this->actingAs($pegawai)->get(route('kinerja.skp.index'))
            ->assertSee('SKP tahun berjalan')
            ->assertSee('Isi rencana aksi bulanan')
            ->assertDontSee('<option value="2027"', false)
            ->assertSee('<option value="2028"', false);
    }
}
