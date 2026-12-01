<?php

namespace Modules\Penugasan\Tests\Feature\Penilaian;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\JejakAudit;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Modules\Penugasan\Models\Penugasan;
use Tests\TestCase;

class KunciPeriodeTest extends TestCase
{
    use MembuatDataPenilaian, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPenilaian();
    }

    public function test_command_mengunci_setelah_batas_penutupan_saja(): void
    {
        $this->tugasDiterima('2027-02-10');

        Carbon::setTestNow(Carbon::create(2027, 3, 5, 23, 59, 59, 'Asia/Jayapura'));
        $this->artisan('kinerja:kunci-periode')->assertSuccessful();
        $this->assertSame(0, PenilaianPeriodik::query()->where('status', 'dikunci')->count());

        Carbon::setTestNow(Carbon::create(2027, 3, 6, 0, 10, 0, 'Asia/Jayapura'));
        $this->artisan('kinerja:kunci-periode')->assertSuccessful();

        $penilaian = PenilaianPeriodik::query()->where('pegawai_id', $this->pegawai->id)->untukPeriode(2027, 2)->sole();
        $this->assertTrue($penilaian->terkunci());
        $this->assertFalse($penilaian->sudahDitetapkan(), 'belum ditetapkan tetap dikunci dengan rating kosong');
        $this->assertSame(1, $penilaian->jumlah_tugas);
        $this->assertFalse(PenilaianPeriodik::query()->untukPeriode(2027, 3)->where('status', 'dikunci')->exists());
    }

    public function test_sesudah_dikunci_verifikasi_umpan_balik_dan_penetapan_ditolak(): void
    {
        $this->ratingPerilaku();
        $menunggu = Penugasan::factory()->selesai()->create([
            'pegawai_id' => $this->pegawai->id,
            'pemberi_tugas_id' => $this->atasan->id,
            'deadline_terbaru' => '2027-02-10 23:59:59',
            'target_value' => null,
        ]);
        $this->artisan('kinerja:kunci-periode')->assertSuccessful();

        $this->actingAs($this->atasan, 'sanctum')
            ->postJson("/api/v1/penugasan/{$menunggu->id}/verifikasi", ['hasil' => 'diterima'])
            ->assertForbidden();
        $this->actingAs($this->atasan)
            ->putJson(route('kinerja.penilaian.perilaku.update', [$this->pegawai, 2027, 2]), ['rating_perilaku' => 'sesuai_ekspektasi'])
            ->assertForbidden();
        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi'])->assertForbidden();
        $this->assertTrue($menunggu->fresh()->terkunci());
    }

    public function test_admin_buka_kunci_wajib_alasan_dan_tercatat(): void
    {
        $admin = $this->buatAtasan('ADMIN');
        PenilaianPeriodik::factory()->untukPeriode(2027, 2)->ditetapkan()->dikunci()->create([
            'pegawai_id' => $this->pegawai->id,
            'penilai_id' => $this->atasan->id,
        ]);
        $url = route('kinerja.penilaian.buka-kunci', [$this->pegawai, 2027, 2]);

        $this->actingAs($this->atasan)->postJson($url, ['alasan' => 'Koreksi data tugas'])->assertForbidden();
        $this->actingAs($admin)->postJson($url, ['alasan' => ''])->assertUnprocessable()->assertJsonValidationErrors('alasan');
        $this->actingAs($admin)->postJson($url, ['alasan' => 'Koreksi verifikasi yang salah input'])->assertOk();

        $penilaian = PenilaianPeriodik::query()->sole();
        $this->assertSame(PenilaianPeriodik::STATUS_DITETAPKAN, $penilaian->status);
        $this->assertNotNull($penilaian->kunci_dibuka_at);
        $jejak = JejakAudit::query()->where('aksi', 'buka_kunci')->sole();
        $this->assertSame('Koreksi verifikasi yang salah input', $jejak->alasan);
        $this->assertSame($admin->id, $jejak->user_id);

        $this->artisan('kinerja:kunci-periode')->assertSuccessful();
        $this->assertSame(PenilaianPeriodik::STATUS_DITETAPKAN, $penilaian->fresh()->status, 'tidak dikunci ulang otomatis');

        $this->ratingPerilaku();
        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi', 'alasan_penyesuaian' => 'Tidak ada tugas, kinerja harian baik.'])->assertOk();
        $this->assertSame(PenilaianPeriodik::STATUS_DIKUNCI, $penilaian->fresh()->status, 'penetapan ulang setelah penutupan langsung mengunci');
    }

    public function test_buka_kunci_penilaian_yang_tidak_dikunci_ditolak(): void
    {
        $admin = $this->buatAtasan('ADMIN');
        PenilaianPeriodik::factory()->untukPeriode(2027, 2)->create(['pegawai_id' => $this->pegawai->id]);

        $this->actingAs($admin)
            ->postJson(route('kinerja.penilaian.buka-kunci', [$this->pegawai, 2027, 2]), ['alasan' => 'Tidak perlu'])
            ->assertForbidden();
    }

    public function test_tugas_periode_terbuka_tidak_terkunci(): void
    {
        $tugas = $this->tugasDiterima('2027-03-10', RatingEkspektasi::Sesuai, ['verifikasi_diterima_at' => null, 'status' => Penugasan::STATUS_PROSES]);
        $this->artisan('kinerja:kunci-periode')->assertSuccessful();

        $this->assertFalse($tugas->fresh()->periodeTerkunci());
    }
}
