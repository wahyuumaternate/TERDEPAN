<?php

namespace Modules\Penugasan\Tests\Feature\Fondasi;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Penugasan\Models\Penugasan;
use Tests\TestCase;

class SerializesDatesWithOffsetTest extends TestCase
{
    use RefreshDatabase;

    public function test_zona_waktu_aplikasi_adalah_wit(): void
    {
        $this->assertSame('Asia/Jayapura', config('app.timezone'));
    }

    public function test_tanggal_diserialisasi_dalam_wit_dengan_offset(): void
    {
        $penugasan = Penugasan::factory()->create([
            'tanggal_diselesaikan' => Carbon::parse('2026-12-10 14:00:00', 'Asia/Jayapura'),
        ]);

        $this->assertSame(
            '2026-12-10T14:00:00+09:00',
            $penugasan->fresh()->toArray()['tanggal_diselesaikan'],
        );
    }

    public function test_tanggal_dari_zona_lain_dikonversi_ke_wit(): void
    {
        $penugasan = Penugasan::factory()->make([
            'tanggal_diselesaikan' => Carbon::parse('2026-12-10 05:00:00', 'UTC'),
        ]);

        $this->assertSame('2026-12-10T14:00:00+09:00', $penugasan->toArray()['tanggal_diselesaikan']);
    }

    public function test_string_iso_utc_disimpan_sebagai_wit(): void
    {
        $penugasan = Penugasan::factory()->create([
            'tanggal_diselesaikan' => '2026-12-10T05:00:00Z',
        ]);

        $this->assertSame(
            '2026-12-10 14:00:00',
            $penugasan->fresh()->tanggal_diselesaikan->format('Y-m-d H:i:s'),
        );
    }
}
