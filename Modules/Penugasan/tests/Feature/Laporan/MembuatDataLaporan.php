<?php

namespace Modules\Penugasan\Tests\Feature\Laporan;

use Illuminate\Support\Facades\Storage;
use Modules\Penugasan\Models\Penugasan;
use Modules\Penugasan\Models\PenugasanEviden;
use Modules\Penugasan\Models\RencanaAksi;
use Modules\Penugasan\Models\Rhk;
use Modules\Penugasan\Models\Skp;
use Modules\Penugasan\Tests\Feature\Penilaian\MembuatDataPenilaian;
use Modules\TerminalData\Models\TdFile;
use Modules\TerminalData\Models\TdFolder;

/**
 * Data bersama test laporan bulanan (waktu dibekukan 20 Maret 2027, lihat MembuatDataPenilaian):
 * SKP dengan dua RHK berurutan, masing-masing punya rencana aksi Februari 2027.
 */
trait MembuatDataLaporan
{
    use MembuatDataPenilaian;

    protected Skp $skp;

    protected Rhk $rhk1;

    protected Rhk $rhk2;

    protected RencanaAksi $ra1;

    protected RencanaAksi $ra2;

    protected function siapkanLaporan(): void
    {
        $this->siapkanPenilaian();

        $this->skp = Skp::factory()->milik($this->pegawai)->untukTahun(2027)->sesuaiEkinerja()->create();
        $this->rhk2 = Rhk::factory()->for($this->skp)->create(['urutan' => 2, 'teks_rhk' => 'RHK kedua tambahan', 'jenis' => 'tambahan']);
        $this->rhk1 = Rhk::factory()->for($this->skp)->create(['urutan' => 1, 'teks_rhk' => 'Tersusunnya dokumen evaluasi RKPD', 'jenis' => 'utama']);
        $this->ra1 = RencanaAksi::factory()->for($this->rhk1)->untukBulan(2027, 2)->create(['uraian' => 'Menyusun laporan monev triwulan']);
        $this->ra2 = RencanaAksi::factory()->for($this->rhk2)->untukBulan(2027, 2)->create(['uraian' => 'Mendukung Musrenbang']);
    }

    protected function tugasRa(RencanaAksi $ra, string $nama, array $atribut = [], bool $diterima = true): Penugasan
    {
        $atribut = ['rencana_aksi_id' => $ra->id, 'nama_tugas' => $nama, ...$atribut];

        return $diterima
            ? $this->tugasDiterima('2027-02-15', \Modules\Penugasan\Enums\RatingEkspektasi::Sesuai, $atribut)
            : $this->tugas('2027-02-15', $atribut);
    }

    protected function buktiLink(Penugasan $tugas, string $judul, bool $internal = false): PenugasanEviden
    {
        return PenugasanEviden::create([
            'penugasan_id' => $tugas->id,
            'jenis' => PenugasanEviden::JENIS_LINK,
            'url' => 'https://contoh.go.id/'.str($judul)->slug(),
            'judul' => $judul,
            'is_internal' => $internal,
            'created_by' => $this->pegawai->id,
        ]);
    }

    protected function buktiBerkas(Penugasan $tugas, string $nama): PenugasanEviden
    {
        Storage::disk('local')->put("terminal-data/{$nama}", 'isi berkas');
        $folder = TdFolder::factory()->create(['created_by' => $this->pegawai->id]);
        $file = TdFile::factory()->create([
            'folder_id' => $folder->id,
            'original_name' => $nama,
            'storage_path' => "terminal-data/{$nama}",
            'disk' => 'local',
            'created_by' => $this->pegawai->id,
        ]);

        return PenugasanEviden::create([
            'penugasan_id' => $tugas->id,
            'jenis' => PenugasanEviden::JENIS_BERKAS,
            'td_file_id' => $file->id,
            'is_internal' => false,
            'created_by' => $this->pegawai->id,
        ]);
    }

    protected function laporanSaya(array $periode = ['periode' => '2027-02'])
    {
        return $this->actingAs($this->pegawai)->get(route('kinerja.laporan.show', $periode));
    }
}
