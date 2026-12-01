<?php

namespace Modules\Penugasan\Tests\Feature\Verifikasi;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Penugasan\Models\JejakAudit;
use Modules\Penugasan\Services\PenugasanActionService;
use Modules\TerminalData\Models\TdFile;
use Modules\TerminalData\Models\TdFolder;
use Tests\TestCase;

/**
 * FR-4.8 dan NFR-3: setiap verifikasi tercatat sebagai riwayat dan jejak audit.
 */
class RiwayatVerifikasiTest extends TestCase
{
    use MembuatTugasVerifikasi, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_revisi_lalu_diterima_tercatat_berurutan(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-03-10 09:00:00', 'Asia/Jayapura'));
        $this->siapkanPegawai();
        $tugas = $this->tugasSelesai();
        $folder = TdFolder::factory()->create(['created_by' => $this->pegawai->id]);
        $tugas->eviden()->attach(TdFile::factory()->create(['folder_id' => $folder->id, 'created_by' => $this->pegawai->id])->id, ['created_by' => $this->pegawai->id]);

        $this->verifikasi($tugas, ['hasil' => 'revisi', 'catatan' => 'Tambah grafik', 'deadline_revisi' => '2027-03-12'])->assertOk();
        Carbon::setTestNow(Carbon::parse('2027-03-11 09:00:00', 'Asia/Jayapura'));
        app(PenugasanActionService::class)->submit($tugas->fresh(), $this->pegawai);
        Carbon::setTestNow(Carbon::parse('2027-03-11 10:00:00', 'Asia/Jayapura'));
        $this->verifikasi($tugas, ['hasil' => 'diterima'])->assertOk();

        $this->actingAs($this->pegawai, 'sanctum')->getJson("/api/v1/penugasan/{$tugas->id}/verifikasi")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.hasil', 'diterima')
            ->assertJsonPath('data.1.hasil', 'revisi')
            ->assertJsonPath('data.1.catatan', 'Tambah grafik')
            ->assertJsonPath('data.1.verifikator.nama', $this->atasan->nama);

        $this->assertSame(
            ['verifikasi_revisi', 'verifikasi_diterima'],
            JejakAudit::query()->where('auditable_id', $tugas->id)->orderBy('created_at')->pluck('aksi')->all(),
        );

        $this->actingAs($this->pegawai)->get(route('penugasan.show', $tugas->id))
            ->assertOk()
            ->assertSee('Verifikasi: Revisi')
            ->assertSee('Tambah grafik');
    }

    public function test_pegawai_lain_tidak_bisa_melihat_riwayat(): void
    {
        $this->siapkanPegawai();
        $tugas = $this->tugasSelesai();

        $this->actingAs($this->buatPegawaiAsn(), 'sanctum')->getJson("/api/v1/penugasan/{$tugas->id}/verifikasi")->assertForbidden();
    }
}
