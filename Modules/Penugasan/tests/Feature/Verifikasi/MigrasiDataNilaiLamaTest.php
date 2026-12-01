<?php

namespace Modules\Penugasan\Tests\Feature\Verifikasi;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Modules\Penugasan\Models\Penugasan;
use Tests\TestCase;

/**
 * Tugas lama yang sudah dinilai (realisasi terisi) dianggap sudah Diterima dan terkunci.
 */
class MigrasiDataNilaiLamaTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'Modules/Penugasan/database/migrations/2026_12_01_171417_tambah_hasil_verifikasi_pada_knj_penugasan.php';

    public function test_tugas_bernilai_lama_menjadi_diterima(): void
    {
        $dinilai = Penugasan::factory()->selesaiDinilai()->create();
        $belum = Penugasan::factory()->selesai()->create();

        Artisan::call('migrate:rollback', ['--path' => self::MIGRATION, '--force' => true]);
        DB::table('knj_penugasan')->where('id', $dinilai->id)->update(['validated_at' => '2026-08-01 10:00:00']);
        Artisan::call('migrate', ['--path' => self::MIGRATION, '--force' => true]);

        $this->assertSame('2026-08-01 10:00:00', $dinilai->fresh()->verifikasi_diterima_at->format('Y-m-d H:i:s'));
        $this->assertTrue($dinilai->fresh()->terkunci());
        $this->assertNull($belum->fresh()->verifikasi_diterima_at);
        $this->assertTrue($belum->fresh()->menungguVerifikasi());
    }
}
