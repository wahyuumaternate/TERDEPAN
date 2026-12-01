<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD FR-7.4, BR-8: satu link bukti dukung per RHK per bulan (rhk_id null = Tugas
     * Lain-lain / kegiatan Kontrak), halaman baca-saja bertoken yang dapat dicabut.
     */
    public function up(): void
    {
        Schema::create('knj_bukti_dukung_link', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rhk_id')->nullable()->constrained('knj_rhk')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('users')->cascadeOnDelete();
            $table->smallInteger('tahun');
            $table->tinyInteger('bulan');
            $table->string('token', 64)->unique();
            $table->timestamp('dicabut_at')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->foreignId('dicabut_oleh')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['pegawai_id', 'tahun', 'bulan']);
        });

        DB::statement('ALTER TABLE knj_bukti_dukung_link ADD CONSTRAINT knj_bukti_dukung_link_bulan_check CHECK (bulan BETWEEN 1 AND 12)');
        DB::statement("CREATE UNIQUE INDEX knj_bukti_dukung_link_aktif_unique ON knj_bukti_dukung_link (pegawai_id, COALESCE(rhk_id, '00000000-0000-0000-0000-000000000000'::uuid), tahun, bulan) WHERE dicabut_at IS NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('knj_bukti_dukung_link');
    }
};
