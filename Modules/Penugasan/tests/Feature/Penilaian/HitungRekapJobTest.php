<?php

namespace Modules\Penugasan\Tests\Feature\Penilaian;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Modules\Penugasan\Jobs\HitungRekapPegawaiJob;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\Penugasan;
use Tests\TestCase;

class HitungRekapJobTest extends TestCase
{
    use MembuatDataPenilaian, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPenilaian();
    }

    public function test_job_didispatch_setelah_submit_dan_verifikasi(): void
    {
        Queue::fake();
        $tugas = $this->tugas('2027-03-25', ['jenis' => Penugasan::JENIS_TAMBAHAN]);
        $tugas->buktiDukung()->create(['jenis' => 'link', 'url' => 'https://contoh.go.id', 'judul' => 'Bukti', 'created_by' => $this->pegawai->id]);

        $this->actingAs($this->pegawai, 'sanctum')->postJson("/api/v1/penugasan/{$tugas->id}/submit")->assertOk();
        Queue::assertPushed(HitungRekapPegawaiJob::class, fn (HitungRekapPegawaiJob $job): bool => $job->pegawaiId === $this->pegawai->id && $job->bulan === 3);

        $tugasFebruari = Penugasan::factory()->selesai()->create([
            'pegawai_id' => $this->pegawai->id, 'pemberi_tugas_id' => $this->atasan->id,
            'deadline_terbaru' => '2027-02-25 23:59:59', 'target_value' => null,
        ]);
        $this->actingAs($this->atasan, 'sanctum')->postJson("/api/v1/penugasan/{$tugasFebruari->id}/verifikasi", ['hasil' => 'diterima'])->assertOk();
        Queue::assertPushed(HitungRekapPegawaiJob::class, fn (HitungRekapPegawaiJob $job): bool => $job->bulan === 2);
    }

    public function test_dispatch_beruntun_untuk_periode_sama_hanya_sekali(): void
    {
        Queue::fake();

        HitungRekapPegawaiJob::dispatch($this->pegawai->id, 2027, 3);
        HitungRekapPegawaiJob::dispatch($this->pegawai->id, 2027, 3);
        HitungRekapPegawaiJob::dispatch($this->pegawai->id, 2027, 2);

        Queue::assertPushed(HitungRekapPegawaiJob::class, 2);
    }

    public function test_job_unik_per_pegawai_periode_dan_menyimpan_rekap(): void
    {
        $job = new HitungRekapPegawaiJob($this->pegawai->id, 2027, 3);
        $this->assertSame("{$this->pegawai->id}-2027-3", $job->uniqueId());

        $this->tugasDiterima('2027-03-02');
        HitungRekapPegawaiJob::dispatchSync($this->pegawai->id, 2027, 3);

        $this->assertSame(1, PenilaianPeriodik::query()->sole()->jumlah_tugas);
    }

    public function test_command_menjadwalkan_periode_berjalan_dan_yang_belum_ditutup(): void
    {
        Queue::fake();

        $this->artisan('kinerja:hitung-rekap')->assertSuccessful();

        Queue::assertPushed(HitungRekapPegawaiJob::class, fn (HitungRekapPegawaiJob $job): bool => $job->pegawaiId === $this->pegawai->id && $job->bulan === 3);
        Queue::assertNotPushed(HitungRekapPegawaiJob::class, fn (HitungRekapPegawaiJob $job): bool => $job->bulan === 2);
    }
}
