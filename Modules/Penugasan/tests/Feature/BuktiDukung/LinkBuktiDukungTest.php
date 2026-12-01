<?php

namespace Modules\Penugasan\Tests\Feature\BuktiDukung;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Models\PenugasanEviden;
use Tests\TestCase;

/**
 * FR-3.2: bukti dukung berupa link berjudul.
 */
class LinkBuktiDukungTest extends TestCase
{
    use MembuatTugasBuktiDukung, RefreshDatabase;

    public function test_tambah_link_web_dan_api(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan);

        $this->actingAs($pegawai)
            ->postJson(route('penugasan.bukti-link', $tugas->id), ['url' => 'https://drive.google.com/file/abc', 'judul' => 'Foto rapat'])
            ->assertCreated()
            ->assertJsonPath('data.jenis', 'link');

        $this->actingAs($pegawai, 'sanctum')
            ->postJson("/api/v1/penugasan/{$tugas->id}/bukti-dukung/link", ['url' => 'https://contoh.go.id/notulen', 'judul' => 'Notulen', 'is_internal' => true])
            ->assertCreated()
            ->assertJsonPath('data.is_internal', true);

        $this->assertSame(['Foto rapat', 'Notulen'], $tugas->buktiDukung()->get()->map->labelTampil()->all());
        $this->assertNull($tugas->buktiDukung()->first()->td_file_id);
    }

    public function test_url_tidak_valid_dan_skema_selain_http_ditolak(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $tugas = $this->tugasBerjalan($pegawai, $atasan);

        foreach (['bukan url', 'javascript:alert(1)', 'ftp://contoh.go.id/berkas'] as $url) {
            $this->actingAs($pegawai, 'sanctum')
                ->postJson("/api/v1/penugasan/{$tugas->id}/bukti-dukung/link", ['url' => $url, 'judul' => 'x'])
                ->assertStatus(422)
                ->assertJsonStructure(['data' => ['url']]);
        }

        $this->actingAs($pegawai, 'sanctum')
            ->postJson("/api/v1/penugasan/{$tugas->id}/bukti-dukung/link", ['url' => 'https://contoh.go.id'])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['judul']]);
    }

    public function test_kolektif_link_terpasang_di_semua_anggota(): void
    {
        $atasan = $this->buatAtasan();
        $koordinator = $this->buatPegawaiAsn($atasan);
        $anggota = $this->buatPegawaiAsn($atasan);
        [$tugasKoordinator, $tugasAnggota] = $this->grupKolektif($koordinator, $anggota, $atasan);

        $this->actingAs($koordinator, 'sanctum')
            ->postJson("/api/v1/penugasan/{$tugasKoordinator->id}/bukti-dukung/link", ['url' => 'https://contoh.go.id/hasil', 'judul' => 'Hasil bersama'])
            ->assertCreated()
            ->assertJsonPath('data.penugasan_id', $tugasKoordinator->id);

        $this->assertSame(1, $tugasAnggota->buktiDukung()->where('jenis', PenugasanEviden::JENIS_LINK)->count());
    }

    public function test_pegawai_lain_403(): void
    {
        $atasan = $this->buatAtasan();
        $tugas = $this->tugasBerjalan($this->buatPegawaiAsn($atasan), $atasan);

        $this->actingAs($this->buatPegawaiAsn($atasan), 'sanctum')
            ->postJson("/api/v1/penugasan/{$tugas->id}/bukti-dukung/link", ['url' => 'https://contoh.go.id', 'judul' => 'x'])
            ->assertForbidden();
    }
}
