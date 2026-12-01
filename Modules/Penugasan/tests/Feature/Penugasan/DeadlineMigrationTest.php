<?php

namespace Modules\Penugasan\Tests\Feature\Penugasan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Modules\Penugasan\Models\Penugasan;
use Tests\TestCase;

/**
 * BR-2a: data deadline lama (tipe date) dipetakan ke 23:59:59, bukan 00:00:00.
 */
class DeadlineMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'Modules/Penugasan/database/migrations/2026_12_01_102042_ubah_deadline_ke_datetime_pada_knj_penugasan_dan_perpanjangan.php';

    public function test_deadline_tanggal_lama_menjadi_akhir_hari(): void
    {
        $penugasan = Penugasan::factory()->create();

        Artisan::call('migrate:rollback', ['--path' => self::MIGRATION, '--force' => true]);
        DB::table('knj_penugasan')->where('id', $penugasan->id)->update([
            'tanggal_selesai' => '2027-03-10',
            'deadline_terbaru' => '2027-03-12',
        ]);

        Artisan::call('migrate', ['--path' => self::MIGRATION, '--force' => true]);

        $baris = DB::table('knj_penugasan')->where('id', $penugasan->id)->first();
        $this->assertSame('2027-03-10 23:59:59', $baris->tanggal_selesai);
        $this->assertSame('2027-03-12 23:59:59', $baris->deadline_terbaru);
    }
}
