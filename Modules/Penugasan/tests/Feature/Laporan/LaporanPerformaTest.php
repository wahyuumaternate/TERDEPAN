<?php

namespace Modules\Penugasan\Tests\Feature\Laporan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Services\LaporanBulananService;
use Tests\TestCase;

class LaporanPerformaTest extends TestCase
{
    use MembuatDataLaporan, RefreshDatabase;

    public function test_jumlah_query_tidak_bergantung_jumlah_tugas(): void
    {
        $this->siapkanLaporan();
        $this->tugasRa($this->ra1, 'Pemanasan');
        app(LaporanBulananService::class)->susun($this->pegawai, 2027, 2, $this->pegawai);

        $hitung = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(LaporanBulananService::class)->susun($this->pegawai->fresh(), 2027, 2, $this->pegawai);
            $jumlah = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $jumlah;
        };

        $sedikit = $hitung();
        Penugasan::factory()->diterima()->count(49)->create([
            'pegawai_id' => $this->pegawai->id, 'rencana_aksi_id' => $this->ra1->id,
            'deadline_terbaru' => '2027-02-12 23:59:59', 'target_value' => null,
        ]);
        $banyak = $hitung();

        $this->assertSame($sedikit, $banyak, "query untuk 50 tugas: {$banyak}");
        $this->assertLessThanOrEqual(20, $banyak);
    }
}
