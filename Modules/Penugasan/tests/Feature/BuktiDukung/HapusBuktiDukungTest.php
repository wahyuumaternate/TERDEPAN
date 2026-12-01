<?php

namespace Modules\Penugasan\Tests\Feature\BuktiDukung;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Penugasan\Models\PenugasanEviden;
use Modules\Penugasan\Services\BuktiDukungService;
use Modules\TerminalData\Models\TdFile;
use Tests\TestCase;

class HapusBuktiDukungTest extends TestCase
{
    use MembuatTugasBuktiDukung, RefreshDatabase;

    public function test_hapus_berkas_dan_link(): void
    {
        Storage::fake(config('filesystems.default'));
        Storage::fake('local');
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan);
        $layanan = app(BuktiDukungService::class);
        $berkas = $layanan->unggahBerkas($tugas, UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), $pegawai);
        $link = $layanan->tambahLink($tugas, 'https://contoh.go.id', 'Link', $pegawai);

        $this->actingAs($pegawai, 'sanctum')->deleteJson("/api/v1/penugasan/{$tugas->id}/bukti-dukung/{$berkas->id}")->assertOk();
        $this->assertSame(0, TdFile::count());

        $this->actingAs($pegawai)->deleteJson(route('penugasan.hapus-bukti', [$tugas->id, $link->id]))->assertOk();
        $this->assertSame(0, PenugasanEviden::count());
    }

    public function test_kolektif_hapus_link_dari_semua_anggota(): void
    {
        $atasan = $this->buatAtasan();
        $koordinator = $this->buatPegawaiAsn($atasan);
        [$tugasKoordinator] = $this->grupKolektif($koordinator, $this->buatPegawaiAsn($atasan), $atasan);
        $link = app(BuktiDukungService::class)->tambahLink($tugasKoordinator, 'https://contoh.go.id', 'Link', $koordinator);
        $this->assertSame(2, PenugasanEviden::count());

        $this->actingAs($koordinator, 'sanctum')->deleteJson("/api/v1/penugasan/{$tugasKoordinator->id}/bukti-dukung/{$link->id}")->assertOk();

        $this->assertSame(0, PenugasanEviden::count());
    }

    public function test_tugas_sudah_selesai_tidak_bisa_dihapus(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan);
        $link = app(BuktiDukungService::class)->tambahLink($tugas, 'https://contoh.go.id', 'Link', $pegawai);
        $tugas->update(['status' => 'selesai']);

        $this->actingAs($pegawai, 'sanctum')->deleteJson("/api/v1/penugasan/{$tugas->id}/bukti-dukung/{$link->id}")->assertForbidden();
        $this->assertModelExists($link);
    }

    public function test_bukti_tugas_lain_404(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan);
        $lain = $this->tugasBerjalan($pegawai, $atasan);
        $link = app(BuktiDukungService::class)->tambahLink($lain, 'https://contoh.go.id', 'Link', $pegawai);

        $this->actingAs($pegawai, 'sanctum')->deleteJson("/api/v1/penugasan/{$tugas->id}/bukti-dukung/{$link->id}")->assertNotFound();
    }
}
