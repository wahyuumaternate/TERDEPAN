<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD E6 menggantikan model penilaian lama. Kedua tabel tidak pernah terisi;
     * migration menolak berjalan bila ternyata ada data, supaya tidak ada yang hilang.
     */
    public function up(): void
    {
        foreach (['knj_nilai_bulanan', 'knj_nilai_tahunan'] as $tabel) {
            if (Schema::hasTable($tabel) && DB::table($tabel)->exists()) {
                throw new RuntimeException("Tabel {$tabel} berisi data; cadangkan dan kosongkan dulu sebelum menghapusnya.");
            }
        }

        Schema::dropIfExists('knj_nilai_tahunan');
        Schema::dropIfExists('knj_nilai_bulanan');
    }

    /**
     * Membuat ulang dengan skema asli dari migration pembuatnya.
     */
    public function down(): void
    {
        (require __DIR__.'/2025_10_15_223805_create_knj_nilai_bulanan_table.php')->up();
        (require __DIR__.'/2025_10_15_223812_create_knj_nilai_tahunan_table.php')->up();
    }
};
