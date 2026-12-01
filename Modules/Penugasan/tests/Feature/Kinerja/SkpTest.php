<?php

namespace Modules\Penugasan\Tests\Feature\Kinerja;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Models\Skp;
use Tests\TestCase;

class SkpTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    public function test_pegawai_asn_mencatat_skp_dengan_pejabat_penilai_atasan_langsung(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $response = $this->actingAs($pegawai)->post(route('kinerja.skp.store'), ['tahun' => 2027]);

        $skp = Skp::firstOrFail();
        $response->assertRedirect(route('kinerja.skp.show', $skp));
        $this->assertSame($pegawai->id, $skp->pegawai_id);
        $this->assertSame($atasan->id, $skp->pejabat_penilai_id);
        $this->assertSame(Skp::STATUS_DRAF, $skp->status);
        $this->assertSame('2027-01-01', $skp->periode_mulai->toDateString());
        $this->assertSame('2027-12-31', $skp->periode_selesai->toDateString());
    }

    public function test_cpns_dan_pppk_juga_bisa_mencatat_skp(): void
    {
        foreach (['CPNS', 'PPPK'] as $status) {
            $pegawai = $this->buatPegawaiAsn(status: $status);

            $this->actingAs($pegawai)->post(route('kinerja.skp.store'), ['tahun' => 2027])->assertRedirect();
        }

        $this->assertSame(2, Skp::count());
    }

    public function test_pegawai_kontrak_tidak_bisa_membuka_maupun_mencatat_skp(): void
    {
        $kontrak = UserProfile::factory()->kontrak()->atasan($this->buatAtasan())->create()->user;

        $this->actingAs($kontrak)->get(route('kinerja.skp.index'))->assertForbidden();
        $this->actingAs($kontrak)->post(route('kinerja.skp.store'), ['tahun' => 2027])->assertForbidden();
        $this->assertSame(0, Skp::count());
    }

    public function test_menu_skp_saya_hanya_tampil_untuk_asn(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $kontrak = UserProfile::factory()->kontrak()->create()->user;

        $this->actingAs($pegawai)->get(route('kinerja.skp.index'))->assertOk()->assertSee('SKP Saya');
        $this->actingAs($kontrak)->get(route('dashboard'))->assertOk()->assertDontSee(route('kinerja.skp.index'));
    }

    public function test_tanpa_atasan_langsung_skp_tidak_bisa_dicatat(): void
    {
        $pegawai = UserProfile::factory()->create()->user;

        $this->actingAs($pegawai)
            ->post(route('kinerja.skp.store'), ['tahun' => 2027])
            ->assertSessionHasErrors('tahun');

        $this->assertSame(0, Skp::count());
    }

    public function test_hanya_satu_skp_aktif_per_tahun(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $this->actingAs($pegawai)->post(route('kinerja.skp.store'), ['tahun' => 2027]);

        $this->actingAs($pegawai)
            ->post(route('kinerja.skp.store'), ['tahun' => 2027])
            ->assertSessionHasErrors('tahun');

        $this->actingAs($pegawai)->post(route('kinerja.skp.store'), ['tahun' => 2028])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, Skp::count());
    }

    public function test_tahun_wajib_dan_valid(): void
    {
        $pegawai = $this->buatPegawaiAsn();

        $this->actingAs($pegawai)->post(route('kinerja.skp.store'), [])->assertSessionHasErrors('tahun');
        $this->actingAs($pegawai)->post(route('kinerja.skp.store'), ['tahun' => 1990])->assertSessionHasErrors('tahun');
    }

    public function test_detail_skp_bisa_dibuka_pemilik_penilai_dan_pimpinan_tetapi_tidak_pegawai_lain(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai);
        $kaban = $this->buatAtasan('KABAN');
        $rekanKerja = $this->buatPegawaiAsn($atasan);

        foreach ([$pegawai, $atasan, $kaban] as $user) {
            $this->actingAs($user)->get(route('kinerja.skp.show', $skp))->assertOk()->assertSee($skp->rhk->first()->teks_rhk);
        }

        $this->actingAs($rekanKerja)->get(route('kinerja.skp.show', $skp))->assertForbidden();
    }

    public function test_ubah_periode_skp_sesuai_mengembalikan_ke_draf(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->put(route('kinerja.skp.update', $skp), [
            'periode_mulai' => '2027-03-01',
            'periode_selesai' => '2027-12-31',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $skp->refresh();
        $this->assertSame('2027-03-01', $skp->periode_mulai->toDateString());
        $this->assertSame(Skp::STATUS_DRAF, $skp->status);
    }

    public function test_periode_selesai_tidak_boleh_sebelum_mulai(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->put(route('kinerja.skp.update', $skp), [
            'periode_mulai' => '2027-06-01',
            'periode_selesai' => '2027-01-01',
        ])->assertSessionHasErrors('periode_selesai');
    }

    public function test_pejabat_penilai_tidak_bisa_mengubah_isi_skp_bawahan(): void
    {
        $atasan = $this->buatAtasan();
        $skp = $this->buatSkpLengkap($this->buatPegawaiAsn($atasan));

        $this->actingAs($atasan)->put(route('kinerja.skp.update', $skp), [
            'periode_mulai' => '2027-03-01',
            'periode_selesai' => '2027-12-31',
        ])->assertForbidden();
    }

    public function test_halaman_skp_baru_tanpa_rhk_menampilkan_form_tambah_rhk(): void
    {
        $pegawai = $this->buatPegawaiAsn();
        $skp = Skp::factory()->milik($pegawai)->create();

        $this->actingAs($pegawai)->get(route('kinerja.skp.show', $skp))
            ->assertOk()
            ->assertSee('Belum ada RHK.')
            ->assertSee('Salin persis dari e-Kinerja BKN')
            ->assertSee('Tambahkan RHK terlebih dahulu.');
    }

    public function test_halaman_skp_menandai_rencana_aksi_yang_lewat_batas(): void
    {
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2027-03-10 08:00:00', 'Asia/Jayapura'));
        $pegawai = $this->buatPegawaiAsn();
        $skp = $this->buatSkpLengkap($pegawai);

        $this->actingAs($pegawai)->get(route('kinerja.skp.show', [$skp, 'bulan' => 3]))
            ->assertOk()
            ->assertSee('sudah melewati batas pengisian')
            ->assertDontSee('placeholder="Uraian rencana aksi"', false);

        $this->actingAs($pegawai)->get(route('kinerja.skp.show', [$skp, 'bulan' => 4]))
            ->assertOk()
            ->assertSee('placeholder="Uraian rencana aksi"', false);

        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_user_tanpa_login_dialihkan(): void
    {
        $this->get(route('kinerja.skp.index'))->assertRedirect(route('login'));
        $this->assertInstanceOf(User::class, $this->buatPegawaiAsn());
    }
}
