<?php

namespace Modules\Penugasan\Tests\Feature\Verifikasi;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Penugasan\Enums\KetepatanWaktu;
use Modules\Penugasan\Models\Penugasan;
use Tests\TestCase;

/**
 * FR-4.5: revisi dengan catatan dan deadline revisi (jam opsional).
 */
class VerifikasiRevisiTest extends TestCase
{
    use MembuatTugasVerifikasi, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2027-03-10 09:00:00', 'Asia/Jayapura'));
        $this->siapkanPegawai();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_catatan_dan_deadline_wajib(): void
    {
        $tugas = $this->tugasSelesai();

        $this->verifikasi($tugas, ['hasil' => 'revisi'])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['catatan', 'deadline_revisi']]);

        $this->verifikasi($tugas, ['hasil' => 'revisi', 'catatan' => 'x', 'deadline_revisi' => '2027-03-09'])
            ->assertStatus(422)
            ->assertJsonPath('data.deadline_revisi.0', 'Deadline revisi harus setelah waktu sekarang.');
    }

    public function test_deadline_tanpa_jam_235959_dan_dengan_jam(): void
    {
        $tugas = $this->tugasSelesai();
        $this->verifikasi($tugas, ['hasil' => 'revisi', 'catatan' => 'Lengkapi tabel', 'deadline_revisi' => '2027-03-12'])->assertOk();

        $tugas->refresh();
        $this->assertSame(Penugasan::STATUS_REVISI, $tugas->status);
        $this->assertSame('2027-03-12 23:59:59', $tugas->deadline_terbaru->format('Y-m-d H:i:s'));
        $this->assertNull($tugas->tanggal_diselesaikan);
        $this->assertSame('2027-03-12 23:59:59', $tugas->verifikasi()->sole()->deadline_revisi->format('Y-m-d H:i:s'));

        $lain = $this->tugasSelesai();
        $this->actingAs($this->atasan)->postJson(route('penugasan.verifikasi', $lain->id), [
            'hasil' => 'revisi', 'catatan' => 'x', 'deadline_revisi' => '2027-03-12', 'jam_revisi' => '14:00',
        ])->assertOk();
        $this->assertSame('2027-03-12 14:00:00', $lain->fresh()->deadline_terbaru->format('Y-m-d H:i:s'));
    }

    public function test_ketepatan_terlambat_tidak_direset(): void
    {
        $tugas = $this->tugasSelesai(['ketepatan_waktu' => KetepatanWaktu::Terlambat, 'menit_terlambat' => 30, 'hari_terlambat' => 1]);

        $this->verifikasi($tugas, ['hasil' => 'revisi', 'catatan' => 'x', 'deadline_revisi' => '2027-03-12'])->assertOk();

        $this->assertSame(KetepatanWaktu::Terlambat, $tugas->fresh()->ketepatan_waktu);
        $this->assertSame(30, $tugas->fresh()->menit_terlambat);
    }
}
