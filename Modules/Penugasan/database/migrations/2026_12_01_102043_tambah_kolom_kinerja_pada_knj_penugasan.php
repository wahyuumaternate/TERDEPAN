<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD E2: kaitan tugas ke rencana aksi (FR-2.2) dan ketepatan waktu pengajuan Selesai (BR-2).
     */
    public function up(): void
    {
        Schema::table('knj_penugasan', function (Blueprint $table) {
            $table->foreignUuid('rencana_aksi_id')->nullable()->after('jenis')->constrained('knj_rencana_aksi')->restrictOnDelete();
            $table->string('ketepatan_waktu', 20)->nullable()->after('tanggal_diselesaikan');
            $table->integer('menit_terlambat')->nullable()->after('ketepatan_waktu');
            $table->smallInteger('hari_terlambat')->nullable()->after('menit_terlambat');
            $table->timestamp('diajukan_selesai_pertama_at')->nullable()->after('hari_terlambat');

            $table->index(['pegawai_id', 'deadline_terbaru']);
            $table->index('rencana_aksi_id');
        });

        DB::statement("ALTER TABLE knj_penugasan ADD CONSTRAINT knj_penugasan_ketepatan_waktu_check CHECK (ketepatan_waktu IN ('tepat_waktu', 'terlambat'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE knj_penugasan DROP CONSTRAINT IF EXISTS knj_penugasan_ketepatan_waktu_check');

        Schema::table('knj_penugasan', function (Blueprint $table) {
            $table->dropIndex(['pegawai_id', 'deadline_terbaru']);
            $table->dropConstrainedForeignId('rencana_aksi_id');
            $table->dropColumn(['ketepatan_waktu', 'menit_terlambat', 'hari_terlambat', 'diajukan_selesai_pertama_at']);
        });
    }
};
