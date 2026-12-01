<?php

namespace Modules\Penugasan\Tests\Feature\Penugasan;

use App\Models\MasterBidang;
use App\Models\MasterJabatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Penugasan\Database\Seeders\PenugasanKinerjaDemoSeeder;
use Modules\Penugasan\Enums\KetepatanWaktu;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\PerpanjanganWaktu;
use Tests\TestCase;

class PenugasanKinerjaDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2027-04-10 08:00:00', 'Asia/Jayapura'));

        foreach (['KABAN' => 1, 'SEKBAN' => 2, 'KABID' => 3, 'KASUBAG' => 3, 'JAFUNG' => 4, 'PELAKSANA' => 5, 'GATEK' => 6] as $kode => $level) {
            MasterJabatan::firstOrCreate(['kode' => $kode], ['nama' => $kode, 'level' => $level]);
        }
        foreach (['BAPPEDA', 'SEKRETARIAT', 'EKONOMI', 'IPW'] as $kode) {
            MasterBidang::firstOrCreate(['kode' => $kode], ['nama' => $kode]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function user(string $awalan): User
    {
        return User::where('email', "{$awalan}.seed.penugasan@test.local")->firstOrFail();
    }

    public function test_membuat_skenario_penugasan_contoh_dan_idempotent(): void
    {
        $this->seed(PenugasanKinerjaDemoSeeder::class);
        $jumlah = Penugasan::count();

        $pelaksana1 = $this->user('pelaksana.ekonomi1');
        $tugasPelaksana = Penugasan::where('pegawai_id', $pelaksana1->id)->get();

        $this->assertTrue($tugasPelaksana->contains(fn (Penugasan $p) => $p->status === 'pending' && $p->rencana_aksi_id === null && $p->wajibRencanaAksi()));
        $this->assertTrue($tugasPelaksana->contains(fn (Penugasan $p) => $p->ketepatan_waktu === KetepatanWaktu::TepatWaktu && $p->rencana_aksi_id !== null));
        $this->assertTrue($tugasPelaksana->contains(fn (Penugasan $p) => $p->ketepatan_waktu === KetepatanWaktu::Terlambat && $p->menit_terlambat === 180 && $p->kategoriKinerja() === Penugasan::KATEGORI_LAIN_LAIN));
        $this->assertTrue($tugasPelaksana->contains(fn (Penugasan $p) => $p->is_mandiri && $p->rencana_aksi_id !== null));
        $this->assertSame(2, Penugasan::where('mode_grup', 'kolektif')->whereNotNull('rencana_aksi_id')->count());
        $this->assertSame(1, PerpanjanganWaktu::where('status', 'menunggu')->count());
        $this->assertTrue(Penugasan::where('pegawai_id', $this->user('jafung.ekonomi')->id)->whereHas('lampiran')->exists());

        $this->assertSame(0, Penugasan::where('status', 'selesai')->whereDoesntHave('buktiDukung')->count());
        $this->assertTrue(Penugasan::whereNotNull('capaian_kuantitas')->exists());
        $this->assertSame(1, Penugasan::diterimaVerifikasi()->count());
        $this->assertSame(1, Penugasan::antreVerifikasi()->count());
        $this->assertSame(1, \Modules\Penugasan\Models\Verifikasi::count());
        $jumlahBukti = \Modules\Penugasan\Models\PenugasanEviden::count();
        $this->assertSame(3, \Modules\Penugasan\Models\UmpanBalikPerilaku::count());
        $this->assertSame(1, \Modules\Penugasan\Models\UmpanBalikPerilaku::whereNull('rating_perilaku')->count());

        $this->seed(PenugasanKinerjaDemoSeeder::class);
        $this->assertSame($jumlah, Penugasan::count());
        $this->assertSame($jumlahBukti, \Modules\Penugasan\Models\PenugasanEviden::count());
        $this->assertSame(1, \Modules\Penugasan\Models\Verifikasi::count());
        $this->assertSame(3, \Modules\Penugasan\Models\UmpanBalikPerilaku::count());
    }

    public function test_akun_contoh_bisa_membuka_tugas_saya_dan_detail(): void
    {
        $this->seed(PenugasanKinerjaDemoSeeder::class);
        $pelaksana1 = $this->user('pelaksana.ekonomi1');
        $tugasBaru = Penugasan::where('pegawai_id', $pelaksana1->id)->where('status', 'pending')->where('is_mandiri', false)->whereNull('grup_id')->sole();

        $this->actingAs($pelaksana1)->get(route('penugasan.tugas-saya'))->assertOk()->assertSee(PenugasanKinerjaDemoSeeder::PENANDA);
        $this->actingAs($pelaksana1)->get(route('penugasan.show', $tugasBaru->id))
            ->assertOk()
            ->assertSee('id="terimaModal"', false);
        $this->actingAs($this->user('kabid.ekonomi'))->get(route('penugasan.tugas-saya', ['tab' => 'diberikan']))->assertOk();
    }
}
