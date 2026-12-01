<?php

namespace Modules\Penugasan\Tests\Feature\Penugasan;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Penugasan\Models\Penugasan;
use Tests\TestCase;

/**
 * NFR-12: penanda Terlambat membandingkan tanggal dan jam, dijalankan tiap 5 menit.
 */
class TandaiTugasTerlambatTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function tugasDeadline1400(): Penugasan
    {
        return Penugasan::factory()->proses()->create(['deadline_terbaru' => Carbon::parse('2027-03-10 14:00:00', 'Asia/Jayapura')]);
    }

    public function test_dijalankan_1403_menandai_terlambat(): void
    {
        $penugasan = $this->tugasDeadline1400();
        Carbon::setTestNow(Carbon::parse('2027-03-10 14:03:00', 'Asia/Jayapura'));

        $this->artisan('penugasan:tandai-terlambat')->assertSuccessful();

        $this->assertSame(Penugasan::STATUS_TERLAMBAT, $penugasan->fresh()->status);
    }

    public function test_dijalankan_1358_belum_terlambat(): void
    {
        $penugasan = $this->tugasDeadline1400();
        Carbon::setTestNow(Carbon::parse('2027-03-10 13:58:00', 'Asia/Jayapura'));

        $this->artisan('penugasan:tandai-terlambat')->assertSuccessful();

        $this->assertSame(Penugasan::STATUS_PROSES, $penugasan->fresh()->status);
    }

    public function test_dijadwalkan_tiap_lima_menit(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command ?? '', 'penugasan:tandai-terlambat'));

        $this->assertNotNull($event);
        $this->assertSame('*/5 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
