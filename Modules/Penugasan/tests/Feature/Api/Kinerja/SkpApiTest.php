<?php

namespace Modules\Penugasan\Tests\Feature\Api\Kinerja;

use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Tests\Feature\Kinerja\MembuatPegawaiKinerja;
use Tests\TestCase;

class SkpApiTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_tanpa_token_401_dengan_envelope(): void
    {
        $this->getJson('/api/v1/kinerja/skp')
            ->assertUnauthorized()
            ->assertExactJson(['status' => false, 'message' => 'Unauthenticated.', 'data' => null]);
    }

    public function test_mencatat_dan_mendaftar_skp(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        Sanctum::actingAs($pegawai);

        $this->postJson('/api/v1/kinerja/skp', ['tahun' => 2027])
            ->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.tahun', 2027)
            ->assertJsonPath('data.pejabat_penilai_id', $atasan->id)
            ->assertJsonPath('data.status', 'draf');

        $this->getJson('/api/v1/kinerja/skp')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pejabat_penilai.nama', $atasan->nama);
    }

    public function test_validasi_gagal_422_dengan_envelope(): void
    {
        Sanctum::actingAs($this->buatPegawaiAsn());

        $this->postJson('/api/v1/kinerja/skp', [])
            ->assertUnprocessable()
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Validasi gagal')
            ->assertJsonStructure(['data' => ['tahun']]);
    }

    public function test_pegawai_kontrak_403_dengan_envelope(): void
    {
        Sanctum::actingAs(UserProfile::factory()->kontrak()->create()->user);

        $this->postJson('/api/v1/kinerja/skp', ['tahun' => 2027])
            ->assertForbidden()
            ->assertExactJson(['status' => false, 'message' => 'Tidak memiliki hak akses', 'data' => null]);
    }

    public function test_skp_tidak_ada_404_dengan_envelope(): void
    {
        Sanctum::actingAs($this->buatPegawaiAsn());

        $this->getJson('/api/v1/kinerja/skp/'.fake()->uuid())
            ->assertNotFound()
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'Data tidak ditemukan');
    }

    public function test_detail_skp_dengan_rencana_aksi_bulan_hak_akses_dan_tanggal_wit(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-03-01 08:00:00', 'Asia/Jayapura'));
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);
        $this->buatRencanaAksi($skp, 3, ['uraian' => 'Maret']);
        $this->buatRencanaAksi($skp, 4, ['uraian' => 'April']);
        Sanctum::actingAs($pegawai);

        $response = $this->getJson("/api/v1/kinerja/skp/{$skp->id}?bulan=3")->assertOk();

        $response->assertJsonPath('data.rhk.0.rencana_aksi.0.uraian', 'Maret')
            ->assertJsonCount(1, 'data.rhk.0.rencana_aksi')
            ->assertJsonCount(1, 'data.rhk.0.indikator')
            ->assertJsonPath('data.hak_akses.ubah', true)
            ->assertJsonPath('data.hak_akses.periksa', false)
            ->assertJsonPath('data.rencana_aksi_bisa_diubah', true);
        $this->assertStringEndsWith('+09:00', $response->json('data.diperiksa_at'));
    }

    public function test_kelola_rhk_lewat_api_dengan_teks_persis(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai, sesuai: false);
        Sanctum::actingAs($pegawai);
        $teks = " RHK  dengan spasi\nganda ";

        $rhkId = $this->postJson("/api/v1/kinerja/skp/{$skp->id}/rhk", $this->dataRhk(['teks_rhk' => $teks]))
            ->assertCreated()
            ->assertJsonPath('data.teks_rhk', $teks)
            ->assertJsonPath('data.urutan', 2)
            ->json('data.id');

        $this->putJson("/api/v1/kinerja/rhk/{$rhkId}", $this->dataRhk(['teks_rhk' => 'Diubah']))
            ->assertOk()
            ->assertJsonPath('data.teks_rhk', 'Diubah');

        $this->postJson("/api/v1/kinerja/rhk/{$rhkId}/pindah/naik")
            ->assertOk()
            ->assertJsonPath('data.0.id', $rhkId);

        $this->deleteJson("/api/v1/kinerja/rhk/{$rhkId}")->assertOk()->assertJsonPath('data', null);
        $this->assertSame(1, Rhk::count());
    }

    public function test_ekspektasi_perilaku_dan_versi_baru(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);
        Sanctum::actingAs($pegawai);

        $this->putJson("/api/v1/kinerja/skp/{$skp->id}/ekspektasi-perilaku", [
            'ekspektasi' => ['harmonis' => 'Menghargai rekan kerja'],
        ])->assertOk()->assertJsonPath('data.0.aspek', 'harmonis');

        $this->postJson("/api/v1/kinerja/skp/{$skp->id}/versi-baru")
            ->assertCreated()
            ->assertJsonPath('data.versi', 2)
            ->assertJsonCount(1, 'data.rhk');

        $this->assertFalse($skp->refresh()->is_aktif);
    }

    public function test_periksa_dan_daftar_skp_bawahan(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai, sesuai: false);

        Sanctum::actingAs($pegawai);
        $this->postJson("/api/v1/kinerja/skp/{$skp->id}/periksa", ['hasil' => 'sesuai'])->assertForbidden();

        Sanctum::actingAs($atasan);
        $this->postJson("/api/v1/kinerja/skp/{$skp->id}/periksa", ['hasil' => 'draf'])
            ->assertUnprocessable()
            ->assertJsonStructure(['data' => ['catatan']]);

        $this->postJson("/api/v1/kinerja/skp/{$skp->id}/periksa", ['hasil' => 'sesuai'])
            ->assertOk()
            ->assertJsonPath('data.status', Skp::STATUS_SESUAI_EKINERJA);

        $this->getJson('/api/v1/kinerja/skp-bawahan?tahun=2027')
            ->assertOk()
            ->assertJsonPath('data.0.pegawai.id', $pegawai->id)
            ->assertJsonPath('data.0.skp.status', Skp::STATUS_SESUAI_EKINERJA);
    }

    public function test_kelola_rencana_aksi_lewat_api(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-03-01 08:00:00', 'Asia/Jayapura'));
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai);
        $rhk = $skp->rhk->first();
        $this->buatRencanaAksi($skp, 2, ['uraian' => 'Februari']);
        Sanctum::actingAs($pegawai);

        $this->postJson("/api/v1/kinerja/skp/{$skp->id}/rencana-aksi/salin", ['bulan' => 3])
            ->assertCreated()
            ->assertJsonPath('data.0.uraian', 'Februari');

        $id = $this->postJson("/api/v1/kinerja/rhk/{$rhk->id}/rencana-aksi", [
            'bulan' => 3, 'uraian' => 'Tambahan Maret', 'target_kuantitas' => 2, 'satuan' => 'dokumen',
        ])->assertCreated()->json('data.id');

        $this->putJson("/api/v1/kinerja/rencana-aksi/{$id}", ['uraian' => 'Diubah'])->assertOk()->assertJsonPath('data.uraian', 'Diubah');
        $this->deleteJson("/api/v1/kinerja/rencana-aksi/{$id}")->assertOk();

        Carbon::setTestNow(Carbon::parse('2027-03-06 00:00:00', 'Asia/Jayapura'));
        $this->postJson("/api/v1/kinerja/rhk/{$rhk->id}/rencana-aksi", ['bulan' => 3, 'uraian' => 'Terlambat'])
            ->assertUnprocessable()
            ->assertJsonStructure(['data' => ['bulan']]);

        Sanctum::actingAs($atasan);
        $this->getJson("/api/v1/kinerja/pegawai/{$pegawai->id}/rencana-aksi?tahun=2027&bulan=3")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.rhk.teks_rhk', $rhk->teks_rhk);

        $this->assertSame(2, RencanaAksi::count());
    }
}
