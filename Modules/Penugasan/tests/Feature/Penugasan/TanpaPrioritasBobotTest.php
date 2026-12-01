<?php

namespace Modules\Penugasan\Tests\Feature\Penugasan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Tests\Feature\Kinerja\MembuatPegawaiKinerja;
use Tests\TestCase;

/**
 * FR-2.1 dan FR-2.8: tanpa prioritas dan bobot; daftar diurutkan dari deadline terdekat.
 */
class TanpaPrioritasBobotTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_prioritas_dan_bobot_yang_dikirim_diabaikan(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $this->actingAs($atasan)->post(route('penugasan.store'), [
            'pegawai_id' => $pegawai->id,
            'jenis' => 'tambahan',
            'prioritas' => 'tinggi',
            'bobot_persen' => 40,
            'nama_tugas' => 'Tugas klien lama',
            'deskripsi' => 'x',
            'tanggal_mulai' => '2027-03-01',
            'tanggal_selesai' => '2027-03-10',
            'jam_selesai' => '14:00',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $penugasan = Penugasan::sole();
        $this->assertNull($penugasan->prioritas);
        $this->assertNull($penugasan->bobot_persen);
        $this->assertSame('2027-03-10 14:00:00', $penugasan->deadline_terbaru->format('Y-m-d H:i:s'));
        $this->assertSame('10 Mar 2027, 14.00 WIT', $penugasan->deadlineLabel());
    }

    public function test_deadline_tanpa_jam_tampil_2359(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $this->actingAs($atasan, 'sanctum')->postJson('/api/v1/penugasan', [
            'pegawai_id' => $pegawai->id,
            'jenis' => 'tambahan',
            'nama_tugas' => 'Tanpa jam',
            'deskripsi' => 'x',
            'tanggal_mulai' => '2027-03-01',
            'tanggal_selesai' => '2027-03-10',
        ])->assertCreated()->assertJsonPath('data.tanggal_selesai', '2027-03-10T23:59:59+09:00');

        $this->assertSame('10 Mar 2027, 23.59 WIT', Penugasan::sole()->deadlineLabel());
    }

    public function test_deadline_format_salah_422(): void
    {
        $atasan = $this->buatAtasan();

        $this->actingAs($atasan, 'sanctum')->postJson('/api/v1/penugasan', [
            'pegawai_id' => $this->buatPegawaiAsn($atasan)->id,
            'jenis' => 'tambahan',
            'nama_tugas' => 'x',
            'deskripsi' => 'x',
            'tanggal_mulai' => '2027-03-01',
            'tanggal_selesai' => '10/03/2027',
        ])->assertStatus(422)->assertJsonPath('status', false)->assertJsonStructure(['data' => ['tanggal_selesai']]);
    }

    public function test_tugas_saya_diurutkan_dari_deadline_terdekat_dan_bisa_difilter_bulan(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-03-01 08:00:00', 'Asia/Jayapura'));
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        foreach (['Tugas April' => '2027-04-05 23:59:59', 'Tugas Maret Akhir' => '2027-03-25 10:00:00', 'Tugas Maret Awal' => '2027-03-05 23:59:59'] as $nama => $deadline) {
            Penugasan::factory()->proses()->create([
                'pegawai_id' => $pegawai->id,
                'pemberi_tugas_id' => $atasan->id,
                'nama_tugas' => $nama,
                'deadline_terbaru' => $deadline,
            ]);
        }

        $this->actingAs($pegawai)->get(route('penugasan.tugas-saya'))
            ->assertOk()
            ->assertSeeInOrder(['Tugas Maret Awal', 'Tugas Maret Akhir', 'Tugas April'])
            ->assertDontSee('Prioritas');

        $this->actingAs($pegawai)->get(route('penugasan.tugas-saya', ['bulan' => '2027-04']))
            ->assertSee('Tugas April')
            ->assertDontSee('Tugas Maret Awal');
    }

    public function test_filter_rhk(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-03-01 08:00:00', 'Asia/Jayapura'));
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $rencanaAksi = $this->buatRencanaAksi($this->buatSkpLengkap($pegawai), 3);
        Penugasan::factory()->proses()->untukRencanaAksi($rencanaAksi)->create(['pegawai_id' => $pegawai->id, 'pemberi_tugas_id' => $atasan->id, 'nama_tugas' => 'Tugas Ber-RHK', 'jenis' => 'pokok']);
        Penugasan::factory()->proses()->create(['pegawai_id' => $pegawai->id, 'pemberi_tugas_id' => $atasan->id, 'nama_tugas' => 'Tugas Lain', 'jenis' => 'tambahan']);

        $this->actingAs($pegawai)->get(route('penugasan.tugas-saya', ['rhk_id' => $rencanaAksi->rhk_id]))
            ->assertOk()
            ->assertSee('Tugas Ber-RHK')
            ->assertDontSee('Tugas Lain');

        $this->actingAs($pegawai, 'sanctum')->getJson('/api/v1/penugasan?rhk_id='.$rencanaAksi->rhk_id)
            ->assertOk()
            ->assertJsonCount(1, 'data.data');
    }
}
