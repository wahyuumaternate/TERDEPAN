<?php

namespace Modules\Penugasan\Tests\Feature\Fondasi;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Penugasan\Models\JejakAudit;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Services\CatatJejakAudit;
use Tests\TestCase;

class CatatJejakAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_mencatat_aksi_dengan_nilai_alasan_dan_pelaku(): void
    {
        $admin = User::factory()->create();
        $penugasan = Penugasan::factory()->create();

        $jejak = app(CatatJejakAudit::class)->catat(
            $penugasan,
            'buka_kunci',
            ['status' => 'dikunci'],
            ['status' => 'ditetapkan'],
            'Koreksi data tugas',
            $admin,
        );

        $jejak->refresh();
        $this->assertTrue($jejak->auditable->is($penugasan));
        $this->assertTrue($jejak->user->is($admin));
        $this->assertSame(['status' => 'dikunci'], $jejak->nilai_lama);
        $this->assertSame(['status' => 'ditetapkan'], $jejak->nilai_baru);
        $this->assertSame('Koreksi data tugas', $jejak->alasan);
        $this->assertNotNull($jejak->created_at);
    }

    public function test_factory_membuat_jejak_untuk_model_tertentu(): void
    {
        $penugasan = Penugasan::factory()->create();

        $jejak = JejakAudit::factory()->untuk($penugasan)->olehSistem()->create();

        $this->assertTrue($jejak->auditable->is($penugasan));
        $this->assertNull($jejak->user_id);
        $this->assertTrue(JejakAudit::factory()->create()->auditable instanceof Penugasan);
    }

    public function test_aksi_sistem_tanpa_pelaku(): void
    {
        $jejak = app(CatatJejakAudit::class)->catat(Penugasan::factory()->create(), 'kunci_periode');

        $this->assertNull($jejak->user_id);
    }

    public function test_rekam_perubahan_hanya_kolom_yang_berubah(): void
    {
        $penugasan = Penugasan::factory()->create(['nama_tugas' => 'Lama', 'deskripsi' => 'Tetap']);

        $jejak = app(CatatJejakAudit::class)->rekamPerubahan(
            $penugasan,
            'ubah',
            ['nama_tugas', 'deskripsi'],
            fn (Penugasan $p) => $p->update(['nama_tugas' => 'Baru']),
        );

        $this->assertSame('Baru', $penugasan->fresh()->nama_tugas);
        $this->assertSame(['nama_tugas' => 'Lama'], $jejak->nilai_lama);
        $this->assertSame(['nama_tugas' => 'Baru'], $jejak->nilai_baru);
    }

    public function test_rekam_perubahan_tanpa_perubahan_tidak_mencatat(): void
    {
        $penugasan = Penugasan::factory()->create(['nama_tugas' => 'Sama']);

        $jejak = app(CatatJejakAudit::class)->rekamPerubahan(
            $penugasan,
            'ubah',
            ['nama_tugas'],
            fn (Penugasan $p) => $p->update(['nama_tugas' => 'Sama']),
        );

        $this->assertNull($jejak);
        $this->assertSame(0, JejakAudit::count());
    }
}
