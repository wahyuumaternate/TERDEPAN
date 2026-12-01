<?php

namespace Modules\Penugasan\Tests\Feature\Penilaian;

use App\Models\MasterBidang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Tests\TestCase;

class HalamanPenilaianTest extends TestCase
{
    use MembuatDataPenilaian, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPenilaian();
    }

    public function test_daftar_bawahan_menghitung_rekap_dan_menampilkan_status(): void
    {
        $this->tugasDiterima('2027-02-10');

        $this->actingAs($this->atasan)->get(route('kinerja.penilaian.index', ['periode' => '2027-02']))
            ->assertOk()
            ->assertSee($this->pegawai->nama)
            ->assertSee('Rekomendasi siap')
            ->assertSee('Sesuai Ekspektasi')
            ->assertSee('Uji coba')
            ->assertSee(route('kinerja.penilaian.show', [$this->pegawai, 2027, 2]), false);

        $this->assertSame(1, PenilaianPeriodik::query()->sole()->jumlah_tugas);
    }

    public function test_tanpa_bawahan_tidak_bisa_membuka_daftar(): void
    {
        $this->actingAs($this->pegawai)->get(route('kinerja.penilaian.index'))->assertForbidden();
    }

    public function test_halaman_penilaian_menampilkan_tugas_dari_pemberi_lain_dan_form_penetapan(): void
    {
        $pemberiLain = $this->buatAtasan();
        $pemberiLain->update(['nama' => 'Kabid Lain Pemberi']);
        $this->tugasDiterima('2027-02-10', RatingEkspektasi::DiAtas, ['pemberi_tugas_id' => $pemberiLain->id, 'nama_tugas' => 'Tugas lintas bidang']);

        $this->actingAs($this->atasan)->get(route('kinerja.penilaian.show', [$this->pegawai, 2027, 2]))
            ->assertOk()
            ->assertSee('Tugas lintas bidang')
            ->assertSee('diberikan oleh Kabid Lain Pemberi')
            ->assertSee('Rekomendasi sistem')
            ->assertSee('id="formPenetapan"', false)
            ->assertSee('id="formPerilaku"', false);
    }

    public function test_bukan_penilai_ditolak_dan_pegawai_kontrak_tidak_ditemukan(): void
    {
        $this->actingAs($this->buatAtasan())->get(route('kinerja.penilaian.show', [$this->pegawai, 2027, 2]))->assertForbidden();

        $kontrak = \App\Models\UserProfile::factory()->kontrak()->atasan($this->atasan)->create()->user;
        $this->actingAs($this->atasan)->get(route('kinerja.penilaian.show', [$kontrak, 2027, 2]))->assertNotFound();
    }

    public function test_rekap_pimpinan_per_bidang(): void
    {
        $kaban = $this->buatAtasan('KABAN');
        PenilaianPeriodik::factory()->untukPeriode(2027, 2)->ditetapkan(RatingEkspektasi::DiAtas, RatingEkspektasi::DiAtas)
            ->create(['pegawai_id' => $this->pegawai->id, 'penilai_id' => $this->atasan->id, 'ditetapkan_at' => now()->setDate(2027, 3, 1)]);

        $this->actingAs($kaban)->get(route('kinerja.rekap-pimpinan.index', ['tahun' => 2027, 'bulan' => 2]))
            ->assertOk()
            ->assertSee($this->pegawai->profile->bidang->nama)
            ->assertSee('Sangat Baik')
            ->assertSee($this->atasan->nama);

        $this->actingAs($this->pegawai)->get(route('kinerja.rekap-pimpinan.index'))->assertForbidden();
    }

    public function test_kabid_hanya_melihat_bidangnya(): void
    {
        $kabid = $this->buatAtasan('KABID');
        $bidangLain = MasterBidang::query()->create(['kode' => 'LAIN', 'nama' => 'Bidang Lain Sekali']);
        $kabid->profile->update(['bidang_id' => $bidangLain->id]);

        $this->actingAs($kabid)->get(route('kinerja.rekap-pimpinan.index', ['tahun' => 2027, 'bulan' => 2]))
            ->assertOk()
            ->assertDontSee($this->pegawai->profile->bidang->nama);
    }

    public function test_api_daftar_dan_detail_penilaian(): void
    {
        $this->tugasDiterima('2027-02-10');
        $this->ratingPerilaku();

        $this->actingAs($this->atasan, 'sanctum')->getJson('/api/v1/kinerja/penilaian?tahun=2027&bulan=2')
            ->assertOk()
            ->assertJsonPath('data.bawahan.0.pegawai.id', $this->pegawai->id)
            ->assertJsonPath('data.bawahan.0.status_tampilan', 'Rekomendasi siap');

        $this->actingAs($this->atasan, 'sanctum')->getJson("/api/v1/kinerja/penilaian/{$this->pegawai->id}/2027/2")
            ->assertOk()
            ->assertJsonPath('data.rekomendasi.rating', 'sesuai_ekspektasi')
            ->assertJsonPath('data.rekomendasi.sementara', false)
            ->assertJsonPath('data.izin.tetapkan', true)
            ->assertJsonPath('data.perilaku.rating_perilaku', 'sesuai_ekspektasi')
            ->assertJsonCount(1, 'data.tugas_tanpa_rhk');

        $this->actingAs($this->atasan, 'sanctum')->postJson("/api/v1/kinerja/penilaian/{$this->pegawai->id}/2027/2/tetapkan", ['rating_hasil_kerja' => 'sesuai_ekspektasi'])
            ->assertOk()
            ->assertJsonPath('data.predikat', 'baik');

        $this->actingAs($this->atasan, 'sanctum')->postJson("/api/v1/kinerja/penilaian/{$this->pegawai->id}/2027/2/tetapkan", ['rating_hasil_kerja' => 'di_atas_ekspektasi'])
            ->assertUnprocessable()
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['data' => ['alasan_penyesuaian']]);
    }
}
