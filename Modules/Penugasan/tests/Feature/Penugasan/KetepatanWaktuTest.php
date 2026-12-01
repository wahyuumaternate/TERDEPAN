<?php

namespace Modules\Penugasan\Tests\Feature\Penugasan;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Penugasan\Enums\KetepatanWaktu;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Services\PenugasanActionService;
use Modules\Penugasan\Tests\Feature\Kinerja\MembuatPegawaiKinerja;
use Modules\TerminalData\Models\TdFile;
use Modules\TerminalData\Models\TdFolder;
use Tests\TestCase;

/**
 * BR-2: ketepatan waktu dibandingkan sampai detik terhadap deadline terbaru;
 * sekali terlambat tetap terlambat.
 */
class KetepatanWaktuTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    private User $atasan;

    private User $pegawai;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2027-03-01 08:00:00', 'Asia/Jayapura'));
        $this->atasan = $this->buatAtasan();
        $this->pegawai = $this->buatPegawaiAsn($this->atasan);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function tugasBerjalan(string $deadline): Penugasan
    {
        $penugasan = Penugasan::factory()->proses()->create([
            'pegawai_id' => $this->pegawai->id,
            'pemberi_tugas_id' => $this->atasan->id,
            'jenis' => Penugasan::JENIS_TAMBAHAN,
            'target_value' => null,
            'tanggal_mulai' => '2027-03-01',
            'tanggal_selesai' => Carbon::parse($deadline, 'Asia/Jayapura'),
            'deadline_terbaru' => Carbon::parse($deadline, 'Asia/Jayapura'),
        ]);
        $folder = TdFolder::factory()->create(['created_by' => $this->pegawai->id]);
        $berkas = TdFile::factory()->create(['folder_id' => $folder->id, 'created_by' => $this->pegawai->id]);
        $penugasan->eviden()->attach($berkas->id, ['created_by' => $this->pegawai->id]);

        return $penugasan;
    }

    private function ajukanSelesaiPada(Penugasan $penugasan, string $waktu): Penugasan
    {
        Carbon::setTestNow(Carbon::parse($waktu, 'Asia/Jayapura'));
        app(PenugasanActionService::class)->submit($penugasan->fresh(), $this->pegawai);

        return $penugasan->fresh();
    }

    public function test_diajukan_tepat_pada_detik_deadline_tepat_waktu(): void
    {
        $penugasan = $this->ajukanSelesaiPada($this->tugasBerjalan('2027-03-10 14:00:00'), '2027-03-10 14:00:00');

        $this->assertSame(KetepatanWaktu::TepatWaktu, $penugasan->ketepatan_waktu);
        $this->assertSame(0, $penugasan->menit_terlambat);
        $this->assertSame(0, $penugasan->hari_terlambat);
        $this->assertSame('2027-03-10 14:00:00', $penugasan->diajukan_selesai_pertama_at->format('Y-m-d H:i:s'));
    }

    public function test_lewat_satu_detik_terlambat_satu_hari(): void
    {
        $penugasan = $this->ajukanSelesaiPada($this->tugasBerjalan('2027-03-10 14:00:00'), '2027-03-10 14:00:01');

        $this->assertSame(KetepatanWaktu::Terlambat, $penugasan->ketepatan_waktu);
        $this->assertSame(1, $penugasan->menit_terlambat);
        $this->assertSame(1, $penugasan->hari_terlambat);
    }

    public function test_terlambat_25_jam_dihitung_dua_hari(): void
    {
        $penugasan = $this->ajukanSelesaiPada($this->tugasBerjalan('2027-03-10 14:00:00'), '2027-03-11 15:00:00');

        $this->assertSame(1500, $penugasan->menit_terlambat);
        $this->assertSame(2, $penugasan->hari_terlambat);
        $this->assertSame('2 hari', $penugasan->lamaTerlambatLabel());
    }

    public function test_deadline_tanpa_jam_berlaku_sampai_235959(): void
    {
        $penugasan = $this->ajukanSelesaiPada($this->tugasBerjalan('2027-03-10 23:59:59'), '2027-03-10 23:59:59');

        $this->assertSame(KetepatanWaktu::TepatWaktu, $penugasan->ketepatan_waktu);
    }

    public function test_pertama_terlambat_lalu_revisi_tepat_waktu_tetap_terlambat(): void
    {
        $penugasan = $this->ajukanSelesaiPada($this->tugasBerjalan('2027-03-10 14:00:00'), '2027-03-10 15:00:00');

        app(PenugasanActionService::class)->verifikasi($penugasan, ['hasil' => 'revisi', 'catatan' => 'Lengkapi', 'deadline_revisi' => '2027-03-15 23:59:59'], $this->atasan);
        $penugasan = $this->ajukanSelesaiPada($penugasan, '2027-03-12 09:00:00');

        $this->assertSame(KetepatanWaktu::Terlambat, $penugasan->ketepatan_waktu);
        $this->assertSame(60, $penugasan->menit_terlambat);
        $this->assertSame('2027-03-10 15:00:00', $penugasan->diajukan_selesai_pertama_at->format('Y-m-d H:i:s'));
    }

    public function test_pertama_tepat_lalu_revisi_lewat_deadline_revisi_terlambat(): void
    {
        $penugasan = $this->ajukanSelesaiPada($this->tugasBerjalan('2027-03-10 14:00:00'), '2027-03-10 10:00:00');
        $this->assertSame(KetepatanWaktu::TepatWaktu, $penugasan->ketepatan_waktu);

        app(PenugasanActionService::class)->verifikasi($penugasan, ['hasil' => 'revisi', 'catatan' => 'Lengkapi', 'deadline_revisi' => '2027-03-12 12:00:00'], $this->atasan);
        $penugasan = $this->ajukanSelesaiPada($penugasan, '2027-03-12 12:30:00');

        $this->assertSame(KetepatanWaktu::Terlambat, $penugasan->ketepatan_waktu);
        $this->assertSame(30, $penugasan->menit_terlambat);
    }

    public function test_perpanjangan_disetujui_memindah_deadline_sehingga_tepat_waktu(): void
    {
        $penugasan = $this->tugasBerjalan('2027-03-10 14:00:00');

        $this->actingAs($this->pegawai)->postJson(route('penugasan.perpanjangan-waktu.ajukan', $penugasan->id), [
            'deadline_diminta' => '2027-03-12',
            'alasan_pengajuan' => 'Data belum lengkap',
        ])->assertOk();
        $pengajuan = $penugasan->perpanjanganWaktu()->sole();
        $this->assertSame('2027-03-12 23:59:59', $pengajuan->deadline_diminta->format('Y-m-d H:i:s'));

        $this->actingAs($this->atasan)->postJson(route('penugasan.perpanjangan-waktu.setujui', [$penugasan->id, $pengajuan->id]), [
            'deadline_disetujui' => '2027-03-12',
            'jam_disetujui' => '10:00',
        ])->assertOk();
        $this->assertSame('2027-03-12 10:00:00', $penugasan->fresh()->deadline_terbaru->format('Y-m-d H:i:s'));

        $penugasan = $this->ajukanSelesaiPada($penugasan, '2027-03-11 09:00:00');
        $this->assertSame(KetepatanWaktu::TepatWaktu, $penugasan->ketepatan_waktu);
    }

    public function test_perpanjangan_harus_setelah_deadline_saat_ini_sampai_detik(): void
    {
        $penugasan = $this->tugasBerjalan('2027-03-10 14:00:00');

        $this->actingAs($this->pegawai)->postJson(route('penugasan.perpanjangan-waktu.ajukan', $penugasan->id), [
            'deadline_diminta' => '2027-03-10',
            'jam_diminta' => '14:00',
            'alasan_pengajuan' => 'x',
        ])->assertStatus(422)->assertJsonValidationErrors('deadline_diminta');

        $this->actingAs($this->pegawai)->postJson(route('penugasan.perpanjangan-waktu.ajukan', $penugasan->id), [
            'deadline_diminta' => '2027-03-10',
            'jam_diminta' => '14:01',
            'alasan_pengajuan' => 'x',
        ])->assertOk();
    }

    public function test_grup_kolektif_waktu_koordinator_berlaku_untuk_semua(): void
    {
        $anggota = $this->buatPegawaiAsn($this->atasan);
        $koordinator = $this->tugasBerjalan('2027-03-10 14:00:00');
        $grupId = (string) Str::uuid();
        $koordinator->update(['grup_id' => $grupId, 'mode_grup' => Penugasan::MODE_GRUP_KOLEKTIF, 'is_koordinator' => true]);
        $tugasAnggota = Penugasan::factory()->proses()->dalamGrup($grupId, Penugasan::MODE_GRUP_KOLEKTIF)->create([
            'pegawai_id' => $anggota->id,
            'pemberi_tugas_id' => $this->atasan->id,
            'deadline_terbaru' => $koordinator->deadline_terbaru,
        ]);

        $this->ajukanSelesaiPada($koordinator, '2027-03-10 16:00:00');

        $this->assertSame(KetepatanWaktu::Terlambat, $tugasAnggota->fresh()->ketepatan_waktu);
        $this->assertSame(120, $tugasAnggota->fresh()->menit_terlambat);
    }
}
