<?php

namespace Modules\Penugasan\Tests\Feature\Kinerja;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Tests\TestCase;

class RhkTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    public function test_menambah_rhk_dengan_indikator_dan_urutan_otomatis(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai, sesuai: false);

        $this->actingAs($pegawai)->post(route('kinerja.rhk.store', $skp), $this->dataRhk([
            'jenis' => 'tambahan',
            'indikator' => [
                ['aspek' => 'kuantitas', 'teks_indikator' => 'Jumlah laporan', 'target' => '12 laporan'],
                ['aspek' => 'waktu', 'teks_indikator' => 'Tepat waktu', 'target' => '12 bulan'],
            ],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $rhk = $skp->rhk()->where('urutan', 2)->firstOrFail();
        $this->assertSame(Rhk::JENIS_TAMBAHAN, $rhk->jenis);
        $this->assertSame(['kuantitas', 'waktu'], $rhk->indikator()->pluck('aspek')->sort()->values()->all());
    }

    public function test_teks_rhk_tersimpan_persis_tanpa_dirapikan(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai, sesuai: false);
        $teks = "  Tersusunnya  dokumen RKPD;\nyang berkualitas (100%).  ";

        $this->actingAs($pegawai)->post(route('kinerja.rhk.store', $skp), $this->dataRhk(['teks_rhk' => $teks]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($teks, $skp->rhk()->where('urutan', 2)->value('teks_rhk'));
    }

    public function test_indikator_wajib_minimal_satu_dan_aspek_valid(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai, sesuai: false);

        $this->actingAs($pegawai)->post(route('kinerja.rhk.store', $skp), $this->dataRhk(['indikator' => []]))
            ->assertSessionHasErrors('indikator');

        $this->actingAs($pegawai)->post(route('kinerja.rhk.store', $skp), $this->dataRhk([
            'indikator' => [['aspek' => 'biaya', 'teks_indikator' => 'x', 'target' => 'y']],
        ]))->assertSessionHasErrors('indikator.0.aspek');
    }

    public function test_mengubah_rhk_mengganti_indikator_dan_mengembalikan_skp_ke_draf(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);
        $rhk = $skp->rhk->first();

        $this->actingAs($pegawai)->put(route('kinerja.rhk.update', $rhk), $this->dataRhk([
            'teks_rhk' => 'Teks baru',
            'indikator' => [['aspek' => 'kualitas', 'teks_indikator' => 'Mutu', 'target' => 'Baik']],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $rhk->refresh();
        $this->assertSame('Teks baru', $rhk->teks_rhk);
        $this->assertSame(['kualitas'], $rhk->indikator()->pluck('aspek')->all());
        $this->assertSame(Skp::STATUS_DRAF, $skp->refresh()->status);
        $this->assertNotNull($skp->catatan_pemeriksa);
    }

    public function test_menghapus_rhk_menomori_ulang_dan_ikut_menghapus_rencana_aksi(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai, sesuai: false);
        $pertama = $skp->rhk->first();
        $kedua = Rhk::factory()->for($skp)->create(['urutan' => 2]);
        $this->buatRencanaAksi($skp, 1);

        $this->actingAs($pegawai)->delete(route('kinerja.rhk.destroy', $pertama))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertModelMissing($pertama);
        $this->assertSame(1, $kedua->refresh()->urutan);
        $this->assertSame(0, RencanaAksi::count());
    }

    public function test_memindahkan_urutan_rhk(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai, sesuai: false);
        $pertama = $skp->rhk->first();
        $kedua = Rhk::factory()->for($skp)->create(['urutan' => 2]);

        $this->actingAs($pegawai)->post(route('kinerja.rhk.pindah', [$kedua, 'naik']))->assertRedirect();

        $this->assertSame(1, $kedua->refresh()->urutan);
        $this->assertSame(2, $pertama->refresh()->urutan);

        $this->actingAs($pegawai)->post(route('kinerja.rhk.pindah', [$kedua, 'naik']))->assertRedirect();
        $this->assertSame(1, $kedua->refresh()->urutan);
    }

    public function test_orang_lain_tidak_bisa_mengubah_rhk(): void
    {
        $atasan = $this->buatAtasan();
        $skp = $this->buatSkpLengkap($this->buatPegawaiAsn($atasan));
        $rhk = $skp->rhk->first();

        $this->actingAs($atasan)->post(route('kinerja.rhk.store', $skp), $this->dataRhk())->assertForbidden();
        $this->actingAs($atasan)->put(route('kinerja.rhk.update', $rhk), $this->dataRhk())->assertForbidden();
        $this->actingAs($atasan)->delete(route('kinerja.rhk.destroy', $rhk))->assertForbidden();
    }

    public function test_rhk_pada_skp_nonaktif_tidak_bisa_diubah(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);
        $skp->update(['is_aktif' => false]);

        $this->actingAs($pegawai)->post(route('kinerja.rhk.store', $skp), $this->dataRhk())->assertForbidden();
    }
}
