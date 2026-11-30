<?php

namespace Modules\Penugasan\Tests\Feature\Fondasi;

use Tests\TestCase;

class LabelUjiCobaTest extends TestCase
{
    public function test_label_tampil_selama_sop_belum_berlaku(): void
    {
        config(['penugasan.kinerja.sop_berlaku' => false]);

        $html = (string) $this->blade('<x-penugasan::label-uji-coba class="ms-2" />');

        $this->assertStringContainsString('Uji coba', $html);
        $this->assertStringContainsString('ms-2', $html);
    }

    public function test_label_tidak_tampil_setelah_sop_berlaku(): void
    {
        config(['penugasan.kinerja.sop_berlaku' => true]);

        $this->blade('<x-penugasan::label-uji-coba />')->assertDontSee('Uji coba');
    }
}
