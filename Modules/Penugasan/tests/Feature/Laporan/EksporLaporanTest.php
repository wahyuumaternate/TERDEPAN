<?php

namespace Modules\Penugasan\Tests\Feature\Laporan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EksporLaporanTest extends TestCase
{
    use MembuatDataLaporan, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanLaporan();
        $this->tugasRa($this->ra1, 'Monev UMKM');
    }

    public function test_pdf_terunduh(): void
    {
        $this->actingAs($this->pegawai)->get(route('kinerja.laporan.pdf', ['periode' => '2027-02']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_csv_berisi_kolom_dan_baris_rhk(): void
    {
        $response = $this->actingAs($this->pegawai)->get(route('kinerja.laporan.excel', ['periode' => '2027-02']));

        $response->assertOk()->assertDownload();
        $isi = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $this->assertStringContainsString('No;Bagian;RHK;"Rencana Aksi";Realisasi;"Bukti Dukung";"Umpan Balik Atasan"', $isi);
        $this->assertStringContainsString('Tersusunnya dokumen evaluasi RKPD', $isi);
        $this->assertStringContainsString('Telah menyelesaikan 1 tugas: (1) Monev UMKM.', $isi);
        $this->assertStringContainsString('Tugas Lain-lain', $isi);
    }
}
