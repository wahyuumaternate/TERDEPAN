<?php

namespace Modules\Penugasan\Tests\Feature\Penugasan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\PenugasanLampiran;
use Modules\Penugasan\Tests\Feature\Kinerja\MembuatPegawaiKinerja;
use Modules\TerminalData\Models\TdFile;
use Modules\TerminalData\Models\TdFolder;
use Tests\TestCase;

/**
 * FR-2.10: lampiran referensi penugasan.
 */
class LampiranPenugasanTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    public function test_link_saat_membuat_tugas_dan_penerima_bisa_membukanya(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $this->actingAs($atasan, 'sanctum')->postJson('/api/v1/penugasan', [
            'pegawai_id' => $pegawai->id,
            'jenis' => 'tambahan',
            'nama_tugas' => 'Dengan lampiran',
            'deskripsi' => 'x',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
            'lampiran' => [['jenis' => 'link', 'judul' => 'Template', 'url' => 'https://contoh.go.id/template']],
        ])->assertCreated();

        $lampiran = PenugasanLampiran::sole();
        $this->actingAs($pegawai)
            ->get(route('penugasan.lampiran.unduh', [$lampiran->penugasan_id, $lampiran->id]))
            ->assertRedirect('https://contoh.go.id/template');
    }

    public function test_berkas_terminal_data_bisa_diunduh_penerima_tapi_pegawai_lain_403(): void
    {
        Storage::fake('local');
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $penugasan = Penugasan::factory()->create(['pegawai_id' => $pegawai->id, 'pemberi_tugas_id' => $atasan->id]);
        Storage::disk('local')->put('terminal-data/referensi.pdf', 'isi');
        $folder = TdFolder::factory()->create(['created_by' => $atasan->id]);
        $berkas = TdFile::factory()->create([
            'folder_id' => $folder->id, 'created_by' => $atasan->id, 'disk' => 'local',
            'storage_path' => 'terminal-data/referensi.pdf', 'original_name' => 'referensi.pdf',
        ]);

        $this->actingAs($atasan)
            ->postJson(route('penugasan.lampiran.store', $penugasan->id), ['jenis' => 'berkas', 'td_file_id' => $berkas->id])
            ->assertCreated();
        $lampiran = $penugasan->lampiran()->sole();
        $this->assertSame('referensi.pdf', $lampiran->judul);

        $this->actingAs($pegawai)->get(route('penugasan.lampiran.unduh', [$penugasan->id, $lampiran->id]))->assertOk();
        $this->actingAs($this->buatPegawaiAsn())->get(route('penugasan.lampiran.unduh', [$penugasan->id, $lampiran->id]))->assertForbidden();
    }

    public function test_hanya_pemberi_tugas_yang_mengelola_lampiran_dan_grup_ikut_semua(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $grupId = (string) Str::uuid();
        $tugas = Penugasan::factory()->count(2)->dalamGrup($grupId, Penugasan::MODE_GRUP_PER_ORANG)->create(['pegawai_id' => $pegawai->id, 'pemberi_tugas_id' => $atasan->id]);

        $this->actingAs($pegawai)
            ->postJson(route('penugasan.lampiran.store', $tugas[0]->id), ['jenis' => 'link', 'judul' => 'x', 'url' => 'https://contoh.go.id'])
            ->assertForbidden();

        $this->actingAs($atasan)
            ->postJson(route('penugasan.lampiran.store', $tugas[0]->id), ['jenis' => 'link', 'judul' => 'Panduan', 'url' => 'https://contoh.go.id'])
            ->assertCreated();
        $this->assertSame(2, PenugasanLampiran::count());

        $this->actingAs($atasan)
            ->postJson(route('penugasan.lampiran.store', $tugas[0]->id), ['jenis' => 'link', 'judul' => 'x', 'url' => 'javascript:alert(1)'])
            ->assertStatus(422);

        $this->actingAs($atasan)
            ->deleteJson(route('penugasan.lampiran.destroy', [$tugas[0]->id, $tugas[0]->lampiran()->sole()->id]))
            ->assertOk();
        $this->assertSame(0, PenugasanLampiran::count());
    }

    public function test_detail_menampilkan_lampiran_dan_kaitan_kinerja(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $penugasan = Penugasan::factory()->create(['pegawai_id' => $pegawai->id, 'pemberi_tugas_id' => $atasan->id, 'jenis' => 'tambahan']);
        PenugasanLampiran::factory()->create(['penugasan_id' => $penugasan->id, 'judul' => 'Surat edaran', 'created_by' => $atasan->id]);

        $this->actingAs($pegawai)->get(route('penugasan.show', $penugasan->id))
            ->assertOk()
            ->assertSee('Surat edaran')
            ->assertSee('Kaitan Kinerja')
            ->assertSee('Tugas Lain-lain')
            ->assertSee('Buka folder bukti dukung');
    }
}
