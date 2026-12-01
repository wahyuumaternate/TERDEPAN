<?php

namespace Modules\Penugasan\Tests\Feature\Kinerja;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Tests\TestCase;

class RencanaAksiTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    private function sekarang(string $waktu): void
    {
        Carbon::setTestNow(Carbon::parse($waktu, 'Asia/Jayapura'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_menambah_rencana_aksi_sebelum_batas(): void
    {
        $this->sekarang('2027-03-05 23:59:59');
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->post(route('kinerja.rencana-aksi.store', $skp->rhk->first()), [
            'bulan' => 3,
            'uraian' => 'Menyusun laporan monev triwulan I',
            'target_kuantitas' => 3,
            'satuan' => 'laporan',
        ])->assertRedirect(route('kinerja.skp.show', [$skp, 'tab' => 'rencana-aksi', 'bulan' => 3]))->assertSessionHasNoErrors();

        $rencanaAksi = RencanaAksi::sole();
        $this->assertSame(2027, $rencanaAksi->tahun);
        $this->assertSame(3, $rencanaAksi->bulan);
        $this->assertSame('3.00', $rencanaAksi->target_kuantitas);
    }

    public function test_rencana_aksi_bulan_berjalan_ditolak_setelah_batas(): void
    {
        $this->sekarang('2027-03-06 00:00:00');
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->post(route('kinerja.rencana-aksi.store', $skp->rhk->first()), [
            'bulan' => 3,
            'uraian' => 'Terlambat diisi',
        ])->assertSessionHasErrors('bulan');

        $this->assertSame(0, RencanaAksi::count());
    }

    public function test_rencana_aksi_bulan_depan_boleh_diisi_kapan_saja(): void
    {
        $this->sekarang('2027-03-20 10:00:00');
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->post(route('kinerja.rencana-aksi.store', $skp->rhk->first()), [
            'bulan' => 4,
            'uraian' => 'Rencana April',
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_satuan_wajib_bila_ada_target(): void
    {
        $this->sekarang('2027-03-01 08:00:00');
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->post(route('kinerja.rencana-aksi.store', $skp->rhk->first()), [
            'bulan' => 3,
            'uraian' => 'Menyusun laporan',
            'target_kuantitas' => 2,
        ])->assertSessionHasErrors('satuan');
    }

    public function test_mengubah_dan_menghapus_rencana_aksi_dan_bulan_tidak_boleh_diubah(): void
    {
        $this->sekarang('2027-03-01 08:00:00');
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);
        $rencanaAksi = $this->buatRencanaAksi($skp, 3);

        $this->actingAs($pegawai)->put(route('kinerja.rencana-aksi.update', $rencanaAksi), [
            'bulan' => 4,
            'uraian' => 'Pindah bulan',
        ])->assertSessionHasErrors('bulan');

        $this->actingAs($pegawai)->put(route('kinerja.rencana-aksi.update', $rencanaAksi), [
            'uraian' => 'Uraian baru',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Uraian baru', $rencanaAksi->refresh()->uraian);

        $this->actingAs($pegawai)->delete(route('kinerja.rencana-aksi.destroy', $rencanaAksi))->assertRedirect();
        $this->assertModelMissing($rencanaAksi);
    }

    public function test_salin_dari_bulan_sebelumnya_tidak_menimpa_yang_sudah_ada(): void
    {
        $this->sekarang('2027-03-01 08:00:00');
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);
        $rhkPertama = $skp->rhk->first();
        $rhkKedua = Rhk::factory()->for($skp)->create(['urutan' => 2]);
        RencanaAksi::factory()->for($rhkPertama)->untukBulan(2027, 2)->bertarget(2, 'laporan')->create(['uraian' => 'Februari RHK 1']);
        RencanaAksi::factory()->for($rhkKedua)->untukBulan(2027, 2)->create(['uraian' => 'Februari RHK 2']);
        RencanaAksi::factory()->for($rhkKedua)->untukBulan(2027, 3)->create(['uraian' => 'Maret RHK 2 sudah ada']);

        $this->actingAs($pegawai)->post(route('kinerja.rencana-aksi.salin', $skp), ['bulan' => 3])
            ->assertRedirect()->assertSessionHasNoErrors();

        $maret = RencanaAksi::query()->where('bulan', 3)->orderBy('uraian')->pluck('uraian')->all();
        $this->assertSame(['Februari RHK 1', 'Maret RHK 2 sudah ada'], $maret);
        $this->assertSame('2.00', RencanaAksi::where('bulan', 3)->where('rhk_id', $rhkPertama->id)->value('target_kuantitas'));
    }

    public function test_salin_januari_ditolak(): void
    {
        $this->sekarang('2027-01-01 08:00:00');
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->post(route('kinerja.rencana-aksi.salin', $skp), ['bulan' => 1])
            ->assertSessionHasErrors('bulan');
    }

    public function test_rencana_aksi_tidak_bisa_dikelola_orang_lain_atau_pada_skp_nonaktif(): void
    {
        $this->sekarang('2027-03-01 08:00:00');
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai);
        $rhk = $skp->rhk->first();

        $this->actingAs($atasan)->post(route('kinerja.rencana-aksi.store', $rhk), ['bulan' => 3, 'uraian' => 'x'])
            ->assertForbidden();

        $skp->update(['is_aktif' => false]);
        $this->actingAs($pegawai)->post(route('kinerja.rencana-aksi.store', $rhk), ['bulan' => 3, 'uraian' => 'x'])
            ->assertForbidden();
    }

    public function test_json_rencana_aksi_penerima_hanya_dari_skp_aktif_yang_sesuai(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai);
        $rhkKedua = Rhk::factory()->for($skp)->tambahan()->create(['urutan' => 2]);
        RencanaAksi::factory()->for($rhkKedua)->untukBulan(2027, 3)->create(['uraian' => 'Dari RHK 2']);
        $this->buatRencanaAksi($skp, 3, ['uraian' => 'Dari RHK 1']);
        $this->buatRencanaAksi($skp, 4, ['uraian' => 'Bulan lain']);

        $draf = Skp::factory()->milik($pegawai)->untukTahun(2028)->create();
        RencanaAksi::factory()->for(Rhk::factory()->for($draf))->untukBulan(2028, 3)->create();

        $response = $this->actingAs($atasan)
            ->getJson(route('kinerja.pegawai.rencana-aksi', [$pegawai, 'tahun' => 2027, 'bulan' => 3]))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertSame(['Dari RHK 1', 'Dari RHK 2'], array_column($response->json('data'), 'uraian'));
        $this->assertSame('tambahan', $response->json('data.1.rhk.jenis'));

        $this->actingAs($atasan)
            ->getJson(route('kinerja.pegawai.rencana-aksi', [$pegawai, 'tahun' => 2028, 'bulan' => 3]))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_json_rencana_aksi_penerima_bisa_dibuka_pegawai_sendiri_dan_ditolak_bagi_pihak_lain(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $rekan = $this->buatPegawaiAsn($atasan);
        $url = route('kinerja.pegawai.rencana-aksi', [$pegawai, 'tahun' => 2027, 'bulan' => 3]);

        $this->actingAs($pegawai)->getJson($url)->assertOk();
        $this->actingAs($rekan)->getJson($url)->assertForbidden();
        $this->actingAs($atasan)->getJson(route('kinerja.pegawai.rencana-aksi', $pegawai))->assertUnprocessable();
    }
}
