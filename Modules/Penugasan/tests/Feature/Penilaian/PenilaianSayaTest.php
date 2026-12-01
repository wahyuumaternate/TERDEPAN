<?php

namespace Modules\Penugasan\Tests\Feature\Penilaian;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\PenilaianPeriodik;
use Tests\TestCase;

class PenilaianSayaTest extends TestCase
{
    use MembuatDataPenilaian, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPenilaian();
    }

    public function test_pegawai_tidak_melihat_sebelum_ditetapkan_dan_melihat_setelahnya(): void
    {
        $this->tugasDiterima('2027-02-10');
        $this->ratingPerilaku(RatingEkspektasi::DiAtas);
        $halaman = route('kinerja.penilaian.show', [$this->pegawai, 2027, 2]);

        $this->actingAs($this->pegawai)->get($halaman)->assertForbidden();
        $this->actingAs($this->pegawai)->get(route('kinerja.penilaian.perilaku.show', [$this->pegawai, 2027, 2]))->assertForbidden();
        $this->actingAs($this->pegawai)->get(route('kinerja.penilaian-saya.index', ['tahun' => 2027]))
            ->assertOk()
            ->assertSee('Belum ditetapkan')
            ->assertDontSee('Lihat</a>', false);

        $this->tetapkan(['rating_hasil_kerja' => 'sesuai_ekspektasi'])->assertOk();

        $this->actingAs($this->pegawai)->get(route('kinerja.penilaian-saya.index', ['tahun' => 2027]))
            ->assertOk()
            ->assertSee('Baik')
            ->assertSee($halaman, false);
        $this->actingAs($this->pegawai)->get($halaman)
            ->assertOk()
            ->assertSee('Penilaian Saya')
            ->assertDontSee('id="formPenetapan"', false)
            ->assertDontSee('id="formPerilaku"', false);
        $this->actingAs($this->pegawai)->get(route('kinerja.penilaian.perilaku.show', [$this->pegawai, 2027, 2]))->assertOk();
    }

    public function test_api_penilaian_saya_menyembunyikan_bulan_yang_belum_ditetapkan(): void
    {
        PenilaianPeriodik::factory()->untukPeriode(2027, 1)->ditetapkan()->create(['pegawai_id' => $this->pegawai->id, 'penilai_id' => $this->atasan->id]);
        PenilaianPeriodik::factory()->untukPeriode(2027, 2)->create(['pegawai_id' => $this->pegawai->id, 'penilai_id' => $this->atasan->id]);

        $this->actingAs($this->pegawai, 'sanctum')->getJson('/api/v1/kinerja/penilaian-saya?tahun=2027')
            ->assertOk()
            ->assertJsonPath('data.penilaian.0.predikat', 'baik')
            ->assertJsonPath('data.penilaian.1.status', 'belum_ditetapkan')
            ->assertJsonMissingPath('data.penilaian.1.rekomendasi_rating_hasil_kerja')
            ->assertJsonPath('data.uji_coba', true);
    }

    public function test_rekap_triwulan_tampil_bila_tiga_bulan_ditetapkan(): void
    {
        foreach ([1, 2, 3] as $bulan) {
            PenilaianPeriodik::factory()->untukPeriode(2027, $bulan)->ditetapkan()->create(['pegawai_id' => $this->pegawai->id, 'penilai_id' => $this->atasan->id]);
        }

        $this->actingAs($this->pegawai)->get(route('kinerja.penilaian-saya.index', ['tahun' => 2027]))
            ->assertOk()
            ->assertSee('Triwulan 1');
    }

    public function test_pegawai_kontrak_tidak_punya_menu_penilaian_saya(): void
    {
        $kontrak = \App\Models\UserProfile::factory()->kontrak()->atasan($this->atasan)->create()->user;

        $this->actingAs($kontrak)->get(route('kinerja.penilaian-saya.index'))->assertForbidden();
    }
}
