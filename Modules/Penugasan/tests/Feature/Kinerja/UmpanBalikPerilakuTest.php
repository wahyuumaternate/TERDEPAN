<?php

namespace Modules\Penugasan\Tests\Feature\Kinerja;

use App\Models\User;
use App\Models\UserProfile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Penugasan\Enums\AspekBerakhlak;
use Modules\Penugasan\Enums\RatingEkspektasi;
use Modules\Penugasan\Models\SkpEkspektasiPerilaku;
use Modules\Penugasan\Models\UmpanBalikPerilaku;
use Modules\Penugasan\Models\UmpanBalikPerilakuAspek;
use Tests\TestCase;

class UmpanBalikPerilakuTest extends TestCase
{
    use MembuatPegawaiKinerja, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2027, 3, 20, 10, 0, 0, 'Asia/Jayapura'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function simpan(User $penilai, User $pegawai, array $data, int $tahun = 2027, int $bulan = 3)
    {
        return $this->actingAs($penilai)->putJson(route('kinerja.penilaian.perilaku.update', [$pegawai, $tahun, $bulan]), $data);
    }

    public function test_atasan_langsung_menyimpan_rating_dan_umpan_balik_aspek(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $this->simpan($atasan, $pegawai, [
            'rating_perilaku' => 'di_atas_ekspektasi',
            'aspek' => ['kolaboratif' => 'Menggerakkan koordinasi lintas bidang.', 'loyal' => ''],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.rating_perilaku', 'di_atas_ekspektasi')
            ->assertJsonPath('data.aspek.6.umpan_balik', 'Menggerakkan koordinasi lintas bidang.');

        $umpanBalik = UmpanBalikPerilaku::query()->sole();
        $this->assertSame($atasan->id, $umpanBalik->penilai_id);
        $this->assertSame(RatingEkspektasi::DiAtas, $umpanBalik->rating_perilaku);
        $this->assertSame([AspekBerakhlak::Kolaboratif], $umpanBalik->aspek->pluck('aspek')->all());
    }

    public function test_menyimpan_dua_kali_tidak_menggandakan_dan_aspek_dikosongkan_terhapus(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $this->simpan($atasan, $pegawai, [
            'rating_perilaku' => 'sesuai_ekspektasi',
            'aspek' => ['akuntabel' => 'Laporan tepat waktu.', 'adaptif' => 'Cepat belajar aplikasi baru.'],
        ])->assertOk();

        $this->simpan($atasan, $pegawai, [
            'rating_perilaku' => 'sesuai_ekspektasi',
            'aspek' => ['akuntabel' => 'Laporan selalu tepat waktu.', 'adaptif' => '   '],
        ])->assertOk();

        $this->assertSame(1, UmpanBalikPerilaku::query()->count());
        $aspek = UmpanBalikPerilakuAspek::query()->get();
        $this->assertCount(1, $aspek);
        $this->assertSame(AspekBerakhlak::Akuntabel, $aspek->first()->aspek);
        $this->assertSame('Laporan selalu tepat waktu.', $aspek->first()->umpan_balik);
    }

    public function test_rating_sesuai_tanpa_aspek_berhasil(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $this->simpan($atasan, $pegawai, ['rating_perilaku' => 'sesuai_ekspektasi'])->assertOk();

        $this->assertSame(RatingEkspektasi::Sesuai, UmpanBalikPerilaku::query()->sole()->rating_perilaku);
    }

    public function test_draf_tanpa_rating_boleh_disimpan_bertahap(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $this->simpan($atasan, $pegawai, ['aspek' => ['harmonis' => 'Menjaga suasana kerja.']])
            ->assertOk()
            ->assertJsonPath('data.rating_perilaku', null);

        $this->assertNull(UmpanBalikPerilaku::query()->sole()->rating_perilaku);
    }

    public function test_rating_bukan_sesuai_tanpa_umpan_balik_aspek_ditolak(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        foreach (['di_bawah_ekspektasi', 'di_atas_ekspektasi'] as $rating) {
            $this->simpan($atasan, $pegawai, ['rating_perilaku' => $rating, 'aspek' => ['loyal' => ' ']])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('aspek');
        }

        $this->assertDatabaseCount('knj_umpan_balik_perilaku', 0);
    }

    public function test_rating_dan_aspek_tidak_dikenal_ditolak(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $this->simpan($atasan, $pegawai, ['rating_perilaku' => 'luar_biasa', 'aspek' => ['jujur' => 'x']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rating_perilaku', 'aspek']);
    }

    public function test_bulan_yang_akan_datang_ditolak_dan_bulan_berjalan_boleh(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $this->simpan($atasan, $pegawai, ['rating_perilaku' => 'sesuai_ekspektasi'], 2027, 4)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('bulan');

        Carbon::setTestNow(Carbon::create(2027, 3, 31, 23, 59, 59, 'Asia/Jayapura'));
        $this->simpan($atasan, $pegawai, ['rating_perilaku' => 'sesuai_ekspektasi'], 2027, 3)->assertOk();
        $this->simpan($atasan, $pegawai, ['rating_perilaku' => 'sesuai_ekspektasi'], 2027, 2)->assertOk();
    }

    public function test_bulan_tidak_valid_tidak_ditemukan(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);

        $this->actingAs($atasan)->get('/kinerja/penilaian/'.$pegawai->id.'/2027/13/perilaku')->assertNotFound();
    }

    public function test_atasan_bukan_langsung_ditolak(): void
    {
        $kaban = $this->buatAtasan('KABAN');
        $kabid = $this->buatPegawaiAsn($kaban);
        $staf = $this->buatPegawaiAsn($kabid);

        $this->simpan($kaban, $staf, ['rating_perilaku' => 'sesuai_ekspektasi'])->assertForbidden();
        $this->simpan($kaban, $staf, ['rating_perilaku' => 'invalid'])->assertForbidden();

        $this->assertDatabaseCount('knj_umpan_balik_perilaku', 0);
    }

    public function test_pegawai_kontrak_tidak_dapat_diberi_umpan_balik(): void
    {
        $atasan = $this->buatAtasan();
        $kontrak = UserProfile::factory()->kontrak()->atasan($atasan)->create()->user;

        $this->simpan($atasan, $kontrak, ['rating_perilaku' => 'sesuai_ekspektasi'])->assertForbidden();
        $this->actingAs($atasan)->get(route('kinerja.penilaian.perilaku.show', [$kontrak, 2027, 3]))->assertForbidden();
    }

    public function test_pegawai_belum_dapat_melihat_umpan_baliknya_sendiri(): void
    {
        $pegawai = $this->buatPegawaiAsn();

        $this->actingAs($pegawai)->get(route('kinerja.penilaian.perilaku.show', [$pegawai, 2027, 3]))->assertForbidden();
        $this->simpan($pegawai, $pegawai, ['rating_perilaku' => 'di_atas_ekspektasi', 'aspek' => ['loyal' => 'Saya loyal.']])->assertForbidden();
    }

    public function test_halaman_menampilkan_ekspektasi_skp_dan_tanpa_rating_bawaan(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai, 2027);
        SkpEkspektasiPerilaku::factory()->for($skp)->create(['aspek' => AspekBerakhlak::Kolaboratif, 'ekspektasi' => 'Aktif berkoordinasi lintas bidang']);

        $this->actingAs($atasan)->get(route('kinerja.penilaian.perilaku.show', [$pegawai, 2027, 3]))
            ->assertOk()
            ->assertSee('Maret 2027')
            ->assertSee('Aktif berkoordinasi lintas bidang')
            ->assertSee('Rating belum dipilih')
            ->assertDontSee('_ekspektasi" checked', false);
    }

    public function test_pimpinan_melihat_tanpa_formulir(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $kaban = $this->buatAtasan('KABAN');
        $umpanBalik = UmpanBalikPerilaku::factory()->untukPeriode(2027, 3)->create(['pegawai_id' => $pegawai->id, 'penilai_id' => $atasan->id]);
        UmpanBalikPerilakuAspek::factory()->for($umpanBalik)->create(['aspek' => AspekBerakhlak::Akuntabel, 'umpan_balik' => 'Bertanggung jawab atas laporan.']);

        $this->actingAs($kaban)->get(route('kinerja.penilaian.perilaku.show', [$pegawai, 2027, 3]))
            ->assertOk()
            ->assertSee('Bertanggung jawab atas laporan.')
            ->assertDontSee('id="formPerilaku"', false);
    }

    public function test_api_mengembalikan_tujuh_aspek_dengan_ekspektasi_dan_menyimpan(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $skp = $this->buatSkpLengkap($pegawai, 2027);
        SkpEkspektasiPerilaku::factory()->for($skp)->create(['aspek' => AspekBerakhlak::Loyal, 'ekspektasi' => 'Menjaga rahasia jabatan']);
        Sanctum::actingAs($atasan);

        $this->getJson(route('api.api.kinerja.penilaian.perilaku.show', [$pegawai, 2027, 3]))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.tersimpan', false)
            ->assertJsonCount(7, 'data.aspek')
            ->assertJsonPath('data.aspek.0.aspek', 'berorientasi_pelayanan')
            ->assertJsonPath('data.aspek.4.ekspektasi', 'Menjaga rahasia jabatan');

        $this->putJson(route('api.api.kinerja.penilaian.perilaku.update', [$pegawai, 2027, 3]), [
            'rating_perilaku' => 'di_bawah_ekspektasi',
            'aspek' => ['loyal' => 'Membagikan dokumen internal tanpa izin.'],
        ])->assertOk()
            ->assertJsonPath('data.tersimpan', true)
            ->assertJsonPath('data.rating_perilaku', 'di_bawah_ekspektasi')
            ->assertJsonPath('data.penilai.id', $atasan->id);
    }

    public function test_api_memakai_envelope_untuk_422_dan_403(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        $orangLain = $this->buatAtasan();

        Sanctum::actingAs($atasan);
        $this->putJson(route('api.api.kinerja.penilaian.perilaku.update', [$pegawai, 2027, 3]), ['rating_perilaku' => 'di_bawah_ekspektasi'])
            ->assertUnprocessable()
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['data' => ['aspek']]);

        Sanctum::actingAs($orangLain);
        $this->getJson(route('api.api.kinerja.penilaian.perilaku.show', [$pegawai, 2027, 3]))
            ->assertForbidden()
            ->assertJsonPath('status', false);
    }

    public function test_skp_bawahan_menampilkan_status_perilaku_bulan_ini(): void
    {
        $atasan = $this->buatAtasan();
        $pegawai = $this->buatPegawaiAsn($atasan);
        UmpanBalikPerilaku::factory()->untukPeriode(2027, 3)->sesuaiEkspektasi()->create(['pegawai_id' => $pegawai->id, 'penilai_id' => $atasan->id]);

        $this->actingAs($atasan)->get(route('kinerja.skp-bawahan.index', ['tahun' => 2027]))
            ->assertOk()
            ->assertSee('Perilaku Maret 2027')
            ->assertSee('Sesuai Ekspektasi')
            ->assertSee(route('kinerja.penilaian.perilaku.show', [$pegawai, 2027, 3]), false);
    }
}
