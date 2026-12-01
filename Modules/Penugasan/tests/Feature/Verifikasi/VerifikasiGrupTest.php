<?php

namespace Modules\Penugasan\Tests\Feature\Verifikasi;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\Verifikasi;
use Tests\TestCase;

class VerifikasiGrupTest extends TestCase
{
    use MembuatTugasVerifikasi, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPegawai();
    }

    public function test_kolektif_hasil_koordinator_berlaku_untuk_anggota(): void
    {
        [$koordinator, $anggota] = $this->grup(Penugasan::MODE_GRUP_KOLEKTIF);

        $this->verifikasi($koordinator, ['hasil' => 'diterima', 'kualitas' => 'di_atas_ekspektasi', 'catatan' => 'Kerja tim baik'])->assertOk();

        $this->assertTrue($anggota->fresh()->sudahDiterima());
        $this->assertSame('di_atas_ekspektasi', $anggota->fresh()->kualitas->value);
        $this->assertSame(2, Verifikasi::count());
        $this->assertTrue($anggota->verifikasi()->exists());
    }

    public function test_per_orang_diverifikasi_terpisah(): void
    {
        [$pertama, $kedua] = $this->grup(Penugasan::MODE_GRUP_PER_ORANG);

        $this->verifikasi($pertama, ['hasil' => 'diterima'])->assertOk();

        $this->assertTrue($pertama->fresh()->sudahDiterima());
        $this->assertFalse($kedua->fresh()->sudahDiterima());
        $this->verifikasi($kedua, ['hasil' => 'revisi', 'catatan' => 'x', 'deadline_revisi' => now()->addDay()->toDateString()])->assertOk();
        $this->assertSame(Penugasan::STATUS_REVISI, $kedua->fresh()->status);
    }
}
