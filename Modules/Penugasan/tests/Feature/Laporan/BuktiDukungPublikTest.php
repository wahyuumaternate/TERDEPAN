<?php

namespace Modules\Penugasan\Tests\Feature\Laporan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Modules\Penugasan\Models\BuktiDukungLink;
use Modules\Penugasan\Services\LaporanBulananService;
use Tests\TestCase;

class BuktiDukungPublikTest extends TestCase
{
    use MembuatDataLaporan, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->siapkanLaporan();
    }

    private function linkRhk1(): BuktiDukungLink
    {
        app(LaporanBulananService::class)->susun($this->pegawai, 2027, 2, $this->pegawai);

        return BuktiDukungLink::query()->aktif()->where('rhk_id', $this->rhk1->id)->sole();
    }

    public function test_halaman_publik_hanya_berisi_bukti_rhk_dan_bulan_itu_tanpa_internal(): void
    {
        $tugas = $this->tugasRa($this->ra1, 'Monev UMKM');
        $this->buktiLink($tugas, 'Dokumen monev publik');
        $this->buktiLink($tugas, 'Catatan internal', internal: true);
        $this->buktiLink($this->tugasRa($this->ra2, 'Musrenbang'), 'Bukti RHK lain');
        $this->buktiLink($this->tugasRa($this->ra1, 'Belum diterima', [], false), 'Belum diterima');
        $bulanLain = $this->tugasDiterima('2027-03-02', \Modules\Penugasan\Enums\RatingEkspektasi::Sesuai, ['rencana_aksi_id' => $this->ra1->id]);
        $this->buktiLink($bulanLain, 'Bukti Maret');

        $this->get(route('bukti-dukung.publik', $this->linkRhk1()->token))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee($this->pegawai->nama)
            ->assertSee('Tersusunnya dokumen evaluasi RKPD')
            ->assertSee('Dokumen monev publik')
            ->assertDontSee('Catatan internal')
            ->assertDontSee('Bukti RHK lain')
            ->assertDontSee('Belum diterima')
            ->assertDontSee('Bukti Maret');
    }

    public function test_link_dibuat_sekali_dan_dicabut_menjadi_404_lalu_diganti(): void
    {
        $this->tugasRa($this->ra1, 'Monev UMKM');
        $link = $this->linkRhk1();
        $this->linkRhk1();
        $this->assertSame(1, BuktiDukungLink::query()->where('rhk_id', $this->rhk1->id)->count());

        $this->actingAs($this->buatAtasan())->postJson(route('kinerja.laporan.bukti-link.cabut', $link))->assertForbidden();
        $this->actingAs($this->pegawai)->postJson(route('kinerja.laporan.bukti-link.cabut', $link))->assertOk();

        auth()->logout();
        $this->get(route('bukti-dukung.publik', $link->token))->assertNotFound();
        $this->assertNotSame($link->token, $this->linkRhk1()->token);
    }

    public function test_admin_dapat_mencabut_link(): void
    {
        $this->tugasRa($this->ra1, 'Monev UMKM');
        $link = $this->linkRhk1();

        $this->actingAs($this->buatAtasan('ADMIN'))->postJson(route('kinerja.laporan.bukti-link.cabut', $link))->assertOk();
        $this->assertNotNull($link->fresh()->dicabut_at);
    }

    public function test_token_tidak_dikenal_404(): void
    {
        $this->get('/bukti/'.str_repeat('a', 48))->assertNotFound();
    }

    public function test_unduh_berkas_lewat_url_bertanda_tangan(): void
    {
        $bukti = $this->buktiBerkas($this->tugasRa($this->ra1, 'Monev UMKM'), 'laporan-monev.pdf');
        $buktiLain = $this->buktiBerkas($this->tugasRa($this->ra2, 'Musrenbang'), 'rhk-lain.pdf');
        $token = $this->linkRhk1()->token;

        $this->get(route('bukti-dukung.publik', $token))->assertOk()->assertSee('laporan-monev.pdf')->assertSee('signature=', false);

        $this->get(URL::temporarySignedRoute('bukti-dukung.publik.berkas', now()->addMinutes(30), ['token' => $token, 'bukti' => $bukti->id]))
            ->assertOk()
            ->assertDownload('laporan-monev.pdf');

        $this->get(route('bukti-dukung.publik.berkas', ['token' => $token, 'bukti' => $bukti->id]))->assertForbidden();
        $this->get(URL::temporarySignedRoute('bukti-dukung.publik.berkas', now()->subMinute(), ['token' => $token, 'bukti' => $bukti->id]))->assertForbidden();
        $this->get(URL::temporarySignedRoute('bukti-dukung.publik.berkas', now()->addMinutes(30), ['token' => $token, 'bukti' => $buktiLain->id]))->assertNotFound();
    }
}
