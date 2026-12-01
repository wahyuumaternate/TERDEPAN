<?php

namespace Modules\Penugasan\Tests\Feature\Kinerja;

use App\Models\MasterBidang;
use App\Models\MasterJabatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Penugasan\Database\Seeders\KinerjaDemoSeeder;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Skp;
use Tests\TestCase;

class KinerjaDemoSeederTest extends TestCase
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

    private function user(string $awalanEmail): User
    {
        return User::where('email', "{$awalanEmail}.seed.penugasan@test.local")->firstOrFail();
    }

    public function test_membuat_skenario_skp_contoh_tahun_berjalan(): void
    {
        $this->seed(KinerjaDemoSeeder::class);

        $jafung = Skp::where('pegawai_id', $this->user('jafung.ekonomi')->id)->sole();
        $this->assertSame(2027, $jafung->tahun);
        $this->assertTrue($jafung->sesuaiEkinerja());
        $this->assertSame(3, $jafung->rhk()->count());
        $this->assertSame(1, $jafung->rhk()->where('jenis', 'tambahan')->count());
        $this->assertSame(3, $jafung->ekspektasiPerilaku()->count());

        $pelaksana1 = Skp::where('pegawai_id', $this->user('pelaksana.ekonomi1')->id)->sole();
        $this->assertSame(
            [1, 2, 3, 4],
            RencanaAksi::whereIn('rhk_id', $pelaksana1->rhk()->pluck('id'))->whereHas('rhk', fn ($q) => $q->where('urutan', 1))->orderBy('bulan')->pluck('bulan')->all(),
        );

        $pelaksana2 = Skp::where('pegawai_id', $this->user('pelaksana.ekonomi2')->id)->sole();
        $this->assertFalse($pelaksana2->sesuaiEkinerja());
        $this->assertNotNull($pelaksana2->catatan_pemeriksa);

        $sekretariat = Skp::where('pegawai_id', $this->user('pelaksana.sekretariat')->id)->orderBy('versi')->get();
        $this->assertSame([false, true], $sekretariat->pluck('is_aktif')->all());
        $this->assertSame([1, 2], $sekretariat->pluck('versi')->all());

        $this->assertSame('dikembalikan', $pelaksana2->tahap());
        $this->assertSame('menunggu', Skp::where('pegawai_id', $this->user('gatek.ekonomi')->id)->sole()->tahap());
        $this->assertSame('sesuai', $jafung->tahap());

        $this->assertFalse(Skp::where('pegawai_id', $this->user('pelaksana.ipw')->id)->exists());
        $this->assertFalse($this->user('jafung.ekonomi')->must_change_password);
    }

    public function test_seeder_idempotent(): void
    {
        $this->seed(KinerjaDemoSeeder::class);
        $jumlahSkp = Skp::count();
        $jumlahRencanaAksi = RencanaAksi::count();

        $this->seed(KinerjaDemoSeeder::class);

        $this->assertSame($jumlahSkp, Skp::count());
        $this->assertSame($jumlahRencanaAksi, RencanaAksi::count());
    }

    public function test_akun_contoh_bisa_membuka_halaman_skp(): void
    {
        $this->seed(KinerjaDemoSeeder::class);
        $kabid = $this->user('kabid.ekonomi');
        $jafungSkp = Skp::where('pegawai_id', $this->user('jafung.ekonomi')->id)->sole();

        $this->actingAs($kabid)->get(route('kinerja.skp-bawahan.index'))
            ->assertOk()
            ->assertSee('Jafung Ekonomi Seed Penugasan')
            ->assertSee('Perlu Anda periksa')
            ->assertSee('Gatek Ekonomi Seed Penugasan');

        $this->actingAs($this->user('jafung.ekonomi'))->get(route('kinerja.skp.show', $jafungSkp))
            ->assertOk()
            ->assertSee('Tersusunnya dokumen RKPD bidang perekonomian');
    }
}
