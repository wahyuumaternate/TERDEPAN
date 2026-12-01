<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD FR-5.1, FR-5.2: umpan balik perilaku bulanan per pegawai ASN beserta rating
     * perilaku yang ditetapkan pejabat penilai. Satu baris per pegawai per bulan.
     */
    public function up(): void
    {
        Schema::create('knj_umpan_balik_perilaku', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('pegawai_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('penilai_id')->constrained('users');
            $table->smallInteger('tahun');
            $table->tinyInteger('bulan');
            $table->string('rating_perilaku', 30)->nullable();
            $table->timestamps();

            $table->unique(['pegawai_id', 'tahun', 'bulan']);
            $table->index(['penilai_id', 'tahun', 'bulan']);
        });

        DB::statement('ALTER TABLE knj_umpan_balik_perilaku ADD CONSTRAINT knj_umpan_balik_perilaku_bulan_check CHECK (bulan BETWEEN 1 AND 12)');
        DB::statement("ALTER TABLE knj_umpan_balik_perilaku ADD CONSTRAINT knj_umpan_balik_perilaku_rating_check CHECK (rating_perilaku IN ('di_bawah_ekspektasi', 'sesuai_ekspektasi', 'di_atas_ekspektasi'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('knj_umpan_balik_perilaku');
    }
};
