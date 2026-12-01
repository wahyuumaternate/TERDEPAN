<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD FR-7.3: suntingan kalimat realisasi oleh pegawai. Tanpa baris = kalimat otomatis.
     */
    public function up(): void
    {
        Schema::create('knj_realisasi_teks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rencana_aksi_id')->unique()->constrained('knj_rencana_aksi')->cascadeOnDelete();
            $table->text('teks_realisasi');
            $table->foreignId('diubah_oleh')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knj_realisasi_teks');
    }
};
