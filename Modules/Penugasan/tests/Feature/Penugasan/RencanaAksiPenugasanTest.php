<?php

namespace Modules\Penugasan\Tests\Feature\Penugasan;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Tests\Feature\Kinerja\MembuatPegawaiKinerja;
use Tests\TestCase;

/**
 * FR-2.2 s.d. FR-2.7: kaitan penugasan ke rencana aksi penerima.
 */
class RencanaAksiPenugasanTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    private User $atasan;

    private User $pegawai;

    private Skp $skp;

    private RencanaAksi $rencanaAksiMaret;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2027-03-01 08:00:00', 'Asia/Jayapura'));
        $this->atasan = $this->buatAtasan();
        $this->pegawai = $this->buatPegawaiAsn($this->atasan);
        $this->skp = $this->buatSkpLengkap($this->pegawai);
        $this->rencanaAksiMaret = $this->buatRencanaAksi($this->skp, 3);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataTugas(array $timpa = []): array
    {
        return array_merge([
            'pegawai_id' => $this->pegawai->id,
            'jenis' => 'pokok',
            'nama_tugas' => 'Menyusun bahan rapat',
            'deskripsi' => 'Bahan rapat koordinasi',
            'tanggal_mulai' => '2027-03-01',
            'tanggal_selesai' => '2027-03-20',
        ], $timpa);
    }

    public function test_pemberi_tugas_memilih_rencana_aksi_penerima(): void
    {
        $this->actingAs($this->atasan, 'sanctum')
            ->postJson('/api/v1/penugasan', $this->dataTugas(['rencana_aksi_id' => $this->rencanaAksiMaret->id]))
            ->assertCreated();

        $penugasan = Penugasan::sole();
        $this->assertSame($this->rencanaAksiMaret->id, $penugasan->rencana_aksi_id);
        $this->assertSame(Penugasan::KATEGORI_RHK_UTAMA, $penugasan->kategoriKinerja());
    }

    public function test_tugas_pokok_tanpa_rencana_aksi_bisa_dibuat_tapi_penerima_wajib_memilih_saat_terima(): void
    {
        $this->actingAs($this->atasan, 'sanctum')->postJson('/api/v1/penugasan', $this->dataTugas())->assertCreated();
        $penugasan = Penugasan::sole();
        $this->assertSame(Penugasan::KATEGORI_BELUM_TERKAIT, $penugasan->kategoriKinerja());

        $this->actingAs($this->pegawai, 'sanctum')
            ->postJson("/api/v1/penugasan/{$penugasan->id}/terima")
            ->assertStatus(422);
        $this->assertSame(Penugasan::STATUS_PENDING, $penugasan->fresh()->status);

        $this->actingAs($this->pegawai, 'sanctum')
            ->postJson("/api/v1/penugasan/{$penugasan->id}/terima", ['rencana_aksi_id' => $this->rencanaAksiMaret->id])
            ->assertOk();

        $this->assertSame(Penugasan::STATUS_PROSES, $penugasan->fresh()->status);
        $this->assertSame($this->rencanaAksiMaret->id, $penugasan->fresh()->rencana_aksi_id);
    }

    public function test_rencana_aksi_milik_orang_lain_ditolak(): void
    {
        $lain = $this->buatPegawaiAsn($this->atasan);
        $rencanaAksiLain = $this->buatRencanaAksi($this->buatSkpLengkap($lain), 3);

        $this->actingAs($this->atasan, 'sanctum')
            ->postJson('/api/v1/penugasan', $this->dataTugas(['rencana_aksi_id' => $rencanaAksiLain->id]))
            ->assertStatus(422)
            ->assertJsonPath('data.rencana_aksi_id.0', 'Rencana aksi tidak ditemukan pada SKP penerima tugas.');
    }

    public function test_rencana_aksi_beda_bulan_deadline_ditolak(): void
    {
        $this->actingAs($this->atasan, 'sanctum')
            ->postJson('/api/v1/penugasan', $this->dataTugas(['tanggal_selesai' => '2027-04-02', 'rencana_aksi_id' => $this->rencanaAksiMaret->id]))
            ->assertStatus(422)
            ->assertJsonPath('data.rencana_aksi_id.0', 'Rencana aksi harus berada di bulan deadline tugas.');
    }

    public function test_skp_belum_sesuai_ekinerja_ditolak(): void
    {
        $this->skp->update(['status' => Skp::STATUS_DRAF]);

        $this->actingAs($this->atasan, 'sanctum')
            ->postJson('/api/v1/penugasan', $this->dataTugas(['rencana_aksi_id' => $this->rencanaAksiMaret->id]))
            ->assertStatus(422);
    }

    public function test_tugas_tambahan_tanpa_rhk_tambahan_masuk_lain_lain_dan_bisa_diterima(): void
    {
        $this->actingAs($this->atasan, 'sanctum')->postJson('/api/v1/penugasan', $this->dataTugas(['jenis' => 'tambahan']))->assertCreated();
        $penugasan = Penugasan::sole();

        $this->assertSame(Penugasan::KATEGORI_LAIN_LAIN, $penugasan->kategoriKinerja());
        $this->actingAs($this->pegawai, 'sanctum')->postJson("/api/v1/penugasan/{$penugasan->id}/terima")->assertOk();
    }

    public function test_tugas_tambahan_hanya_ke_rhk_tambahan(): void
    {
        $this->actingAs($this->atasan, 'sanctum')
            ->postJson('/api/v1/penugasan', $this->dataTugas(['jenis' => 'tambahan', 'rencana_aksi_id' => $this->rencanaAksiMaret->id]))
            ->assertStatus(422);

        $rhkTambahan = Rhk::factory()->tambahan()->for($this->skp)->create(['urutan' => 2]);
        $rencanaAksiTambahan = RencanaAksi::factory()->for($rhkTambahan)->untukBulan(2027, 3)->create();

        $this->actingAs($this->atasan, 'sanctum')
            ->postJson('/api/v1/penugasan', $this->dataTugas(['jenis' => 'tambahan', 'rencana_aksi_id' => $rencanaAksiTambahan->id]))
            ->assertCreated();
        $this->assertSame(Penugasan::KATEGORI_RHK_TAMBAHAN, Penugasan::sole()->kategoriKinerja());
    }

    public function test_pegawai_kontrak_tanpa_rencana_aksi_bisa_diterima(): void
    {
        $kontrak = UserProfile::factory()->kontrak()->atasan($this->atasan)->create()->user;

        $this->actingAs($this->atasan, 'sanctum')->postJson('/api/v1/penugasan', $this->dataTugas(['pegawai_id' => $kontrak->id]))->assertCreated();
        $penugasan = Penugasan::sole();

        $this->assertSame(Penugasan::KATEGORI_NON_ASN, $penugasan->kategoriKinerja());
        $this->actingAs($kontrak, 'sanctum')->postJson("/api/v1/penugasan/{$penugasan->id}/terima")->assertOk();
    }

    public function test_grup_setiap_anggota_dikaitkan_ke_rencana_aksinya_sendiri(): void
    {
        $anggota = $this->buatPegawaiAsn($this->atasan);
        $rencanaAksiAnggota = $this->buatRencanaAksi($this->buatSkpLengkap($anggota), 3);

        $this->actingAs($this->atasan, 'sanctum')->postJson('/api/v1/penugasan/berikan-tugas-grup', [
            ...collect($this->dataTugas())->except('pegawai_id')->all(),
            'pegawai_ids' => [$this->pegawai->id, $anggota->id],
            'mode_grup' => 'kolektif',
            'koordinator_id' => $this->pegawai->id,
            'rencana_aksi_ids' => [$this->pegawai->id => $this->rencanaAksiMaret->id, $anggota->id => $rencanaAksiAnggota->id],
        ])->assertCreated();

        $this->assertSame($this->rencanaAksiMaret->id, Penugasan::where('pegawai_id', $this->pegawai->id)->value('rencana_aksi_id'));
        $this->assertSame($rencanaAksiAnggota->id, Penugasan::where('pegawai_id', $anggota->id)->value('rencana_aksi_id'));

        $this->actingAs($this->atasan, 'sanctum')->postJson('/api/v1/penugasan/berikan-tugas-grup', [
            ...collect($this->dataTugas())->except('pegawai_id')->all(),
            'pegawai_ids' => [$this->pegawai->id, $anggota->id],
            'mode_grup' => 'per_orang',
            'rencana_aksi_ids' => [$anggota->id => $this->rencanaAksiMaret->id],
        ])->assertStatus(422)->assertJsonValidationErrors("rencana_aksi_ids.{$anggota->id}", 'data');
    }

    public function test_terima_koordinator_kolektif_tidak_menyalin_rencana_aksi_ke_anggota(): void
    {
        $anggota = $this->buatPegawaiAsn($this->atasan);
        $this->actingAs($this->atasan, 'sanctum')->postJson('/api/v1/penugasan/berikan-tugas-grup', [
            ...collect($this->dataTugas())->except('pegawai_id')->all(),
            'pegawai_ids' => [$this->pegawai->id, $anggota->id],
            'mode_grup' => 'kolektif',
            'koordinator_id' => $this->pegawai->id,
        ])->assertCreated();
        $koordinator = Penugasan::where('pegawai_id', $this->pegawai->id)->sole();

        $this->actingAs($this->pegawai, 'sanctum')
            ->postJson("/api/v1/penugasan/{$koordinator->id}/terima", ['rencana_aksi_id' => $this->rencanaAksiMaret->id])
            ->assertOk();

        $tugasAnggota = Penugasan::where('pegawai_id', $anggota->id)->sole();
        $this->assertSame(Penugasan::STATUS_PROSES, $tugasAnggota->status);
        $this->assertNull($tugasAnggota->rencana_aksi_id);

        $rencanaAksiAnggota = $this->buatRencanaAksi($this->buatSkpLengkap($anggota), 3);
        $this->actingAs($anggota, 'sanctum')
            ->postJson("/api/v1/penugasan/{$tugasAnggota->id}/rencana-aksi", ['rencana_aksi_id' => $rencanaAksiAnggota->id])
            ->assertOk();
        $this->assertSame($rencanaAksiAnggota->id, $tugasAnggota->fresh()->rencana_aksi_id);
    }

    public function test_mandiri_dikaitkan_pegawai_dan_bisa_diubah_atasan_saat_menyetujui(): void
    {
        $rencanaAksiLain = $this->buatRencanaAksi($this->skp, 3, ['uraian' => 'Rencana aksi lain']);

        $this->actingAs($this->pegawai, 'sanctum')->postJson('/api/v1/penugasan', $this->dataTugas([
            'atasan_id' => $this->atasan->id,
            'rencana_aksi_id' => $this->rencanaAksiMaret->id,
        ]))->assertCreated();
        $penugasan = Penugasan::sole();
        $this->assertTrue($penugasan->is_mandiri);

        $this->actingAs($this->atasan, 'sanctum')
            ->postJson("/api/v1/penugasan/{$penugasan->id}/approve-mandiri", ['rencana_aksi_id' => $rencanaAksiLain->id])
            ->assertOk();

        $this->assertSame($rencanaAksiLain->id, $penugasan->fresh()->rencana_aksi_id);
    }

    public function test_mandiri_pokok_tanpa_rencana_aksi_tidak_bisa_disetujui(): void
    {
        $this->actingAs($this->pegawai, 'sanctum')->postJson('/api/v1/penugasan', $this->dataTugas(['atasan_id' => $this->atasan->id]))->assertCreated();
        $penugasan = Penugasan::sole();

        $this->actingAs($this->atasan, 'sanctum')
            ->postJson("/api/v1/penugasan/{$penugasan->id}/approve-mandiri")
            ->assertStatus(422);
    }

    public function test_pegawai_lain_tidak_bisa_mengubah_kaitan(): void
    {
        $penugasan = Penugasan::factory()->proses()->create(['pegawai_id' => $this->pegawai->id, 'pemberi_tugas_id' => $this->atasan->id, 'jenis' => 'pokok', 'deadline_terbaru' => '2027-03-20 23:59:59']);
        $lain = $this->buatPegawaiAsn($this->atasan);

        $this->actingAs($lain, 'sanctum')
            ->postJson("/api/v1/penugasan/{$penugasan->id}/rencana-aksi", ['rencana_aksi_id' => $this->rencanaAksiMaret->id])
            ->assertForbidden();
    }

    public function test_penanda_rencana_aksi_tidak_sesuai_bulan_setelah_perpanjangan(): void
    {
        $penugasan = Penugasan::factory()->proses()->untukRencanaAksi($this->rencanaAksiMaret)->create([
            'pegawai_id' => $this->pegawai->id,
            'pemberi_tugas_id' => $this->atasan->id,
            'jenis' => 'pokok',
            'deadline_terbaru' => '2027-04-02 23:59:59',
        ]);

        $this->assertTrue($penugasan->rencanaAksiTidakSesuaiBulanDeadline());
        $this->actingAs($this->pegawai)->get(route('penugasan.show', $penugasan->id))
            ->assertOk()
            ->assertSee('Rencana aksi tidak sesuai bulan deadline');
    }

    public function test_rencana_aksi_yang_dipakai_penugasan_tidak_bisa_dihapus(): void
    {
        Penugasan::factory()->untukRencanaAksi($this->rencanaAksiMaret)->create(['pegawai_id' => $this->pegawai->id, 'pemberi_tugas_id' => $this->atasan->id]);

        $this->actingAs($this->pegawai)
            ->delete(route('kinerja.rencana-aksi.destroy', $this->rencanaAksiMaret))
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertModelExists($this->rencanaAksiMaret);
    }
}
