<?php

namespace Modules\Penugasan\Tests\Feature\BuktiDukung;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Penugasan\Models\PenugasanEviden;
use Modules\TerminalData\Models\TdFile;
use Tests\TestCase;

/**
 * FR-3.1, FR-3.5: unggah berkas bukti dukung.
 */
class UnggahBuktiDukungTest extends TestCase
{
    use MembuatTugasBuktiDukung, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('filesystems.default'));
        Storage::fake('local');
    }

    public function test_pemilik_mengunggah_berkas_lewat_api(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan);

        $this->actingAs($pegawai, 'sanctum')
            ->post("/api/v1/penugasan/{$tugas->id}/bukti-dukung", ['file' => UploadedFile::fake()->create('laporan.pdf', 200, 'application/pdf'), 'is_internal' => '1'], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.jenis', 'berkas')
            ->assertJsonPath('data.is_internal', true)
            ->assertJsonPath('data.file.original_name', 'laporan.pdf');

        $this->assertSame(1, $tugas->buktiDukung()->count());
        $this->actingAs($pegawai, 'sanctum')->getJson("/api/v1/penugasan/{$tugas->id}/bukti-dukung")
            ->assertOk()
            ->assertJsonPath('data.0.judul', 'laporan.pdf');
    }

    public function test_tipe_dan_ukuran_ditolak(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan);

        $this->actingAs($pegawai, 'sanctum')
            ->post("/api/v1/penugasan/{$tugas->id}/bukti-dukung", ['file' => UploadedFile::fake()->create('skrip.exe', 10)], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        $this->actingAs($pegawai, 'sanctum')
            ->post("/api/v1/penugasan/{$tugas->id}/bukti-dukung", ['file' => UploadedFile::fake()->create('besar.pdf', 102401, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertStatus(422);
    }

    public function test_bukan_pemilik_403_dan_tugas_pending_403(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan);

        $this->actingAs($atasan, 'sanctum')
            ->post("/api/v1/penugasan/{$tugas->id}/bukti-dukung", ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertForbidden();

        $tugas->update(['status' => 'pending']);
        $this->actingAs($pegawai, 'sanctum')
            ->post("/api/v1/penugasan/{$tugas->id}/bukti-dukung", ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_kolektif_satu_tdfile_untuk_semua_anggota_dan_anggota_bukan_koordinator_403(): void
    {
        $atasan = $this->buatAtasan();
        $koordinator = $this->buatPegawaiAsn($atasan);
        $anggota = $this->buatPegawaiAsn($atasan);
        [$tugasKoordinator, $tugasAnggota] = $this->grupKolektif($koordinator, $anggota, $atasan);

        $this->actingAs($koordinator)
            ->post(route('penugasan.upload-bukti', $tugasKoordinator->id), ['file' => UploadedFile::fake()->create('bersama.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertJson(['success' => true]);

        $this->assertSame(1, TdFile::count());
        $this->assertSame(2, PenugasanEviden::count());
        $this->assertSame($tugasKoordinator->buktiDukung()->value('td_file_id'), $tugasAnggota->buktiDukung()->value('td_file_id'));

        $this->actingAs($anggota)
            ->post(route('penugasan.upload-bukti', $tugasAnggota->id), ['file' => UploadedFile::fake()->create('lain.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertForbidden();
    }
}
