<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD FR-4.8: riwayat verifikasi tugas (Diterima / Revisi / Ditolak) beserta aspek
     * waktu, kuantitas, dan kualitas saat verifikasi dilakukan.
     */
    public function up(): void
    {
        Schema::create('knj_verifikasi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('penugasan_id')->constrained('knj_penugasan')->cascadeOnDelete();
            $table->foreignId('verifikator_id')->constrained('users');
            $table->string('hasil', 10);
            $table->string('kualitas', 30)->nullable();
            $table->boolean('kuantitas_tercapai')->nullable();
            $table->string('ketepatan_waktu', 20)->nullable();
            $table->decimal('capaian_kuantitas', 10, 2)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('deadline_revisi')->nullable();
            $table->timestamps();

            $table->index(['penugasan_id', 'created_at']);
        });

        DB::statement("ALTER TABLE knj_verifikasi ADD CONSTRAINT knj_verifikasi_hasil_check CHECK (hasil IN ('diterima', 'revisi', 'ditolak'))");
        DB::statement("ALTER TABLE knj_verifikasi ADD CONSTRAINT knj_verifikasi_kualitas_check CHECK (kualitas IN ('di_bawah_ekspektasi', 'sesuai_ekspektasi', 'di_atas_ekspektasi'))");
        DB::statement("ALTER TABLE knj_verifikasi ADD CONSTRAINT knj_verifikasi_ketepatan_waktu_check CHECK (ketepatan_waktu IN ('tepat_waktu', 'terlambat'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('knj_verifikasi');
    }
};
