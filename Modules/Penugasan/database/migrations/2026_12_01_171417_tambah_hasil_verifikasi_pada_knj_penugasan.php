<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD E4: hasil verifikasi terakhir pada tugas dan status final `tidak_diterima`.
     * Kolom `diterima_at` sudah dipakai untuk waktu pegawai menerima tugas, sehingga waktu
     * tugas Diterima saat verifikasi disimpan di `verifikasi_diterima_at`.
     */
    public function up(): void
    {
        Schema::table('knj_penugasan', function (Blueprint $table) {
            $table->string('kualitas', 30)->nullable()->after('hari_terlambat');
            $table->boolean('kuantitas_tercapai')->nullable()->after('kualitas');
            $table->timestamp('verifikasi_diterima_at')->nullable()->after('kuantitas_tercapai');
        });

        DB::statement("ALTER TABLE knj_penugasan ADD CONSTRAINT knj_penugasan_kualitas_check CHECK (kualitas IN ('di_bawah_ekspektasi', 'sesuai_ekspektasi', 'di_atas_ekspektasi'))");
        DB::statement('ALTER TABLE knj_penugasan DROP CONSTRAINT IF EXISTS knj_penugasan_status_check');
        DB::statement("ALTER TABLE knj_penugasan ADD CONSTRAINT knj_penugasan_status_check CHECK (status::text = ANY (ARRAY['pending','proses','revisi','terlambat','selesai','ditolak','tidak_diterima']))");

        // Tugas yang sudah dinilai dengan model lama dianggap sudah Diterima (terkunci).
        DB::statement('UPDATE knj_penugasan SET verifikasi_diterima_at = COALESCE(validated_at, updated_at) WHERE realisasi_persen IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement("UPDATE knj_penugasan SET status = 'selesai' WHERE status = 'tidak_diterima'");
        DB::statement('ALTER TABLE knj_penugasan DROP CONSTRAINT IF EXISTS knj_penugasan_status_check');
        DB::statement("ALTER TABLE knj_penugasan ADD CONSTRAINT knj_penugasan_status_check CHECK (status::text = ANY (ARRAY['pending','proses','revisi','terlambat','selesai','ditolak']))");
        DB::statement('ALTER TABLE knj_penugasan DROP CONSTRAINT IF EXISTS knj_penugasan_kualitas_check');

        Schema::table('knj_penugasan', function (Blueprint $table) {
            $table->dropColumn(['kualitas', 'kuantitas_tercapai', 'verifikasi_diterima_at']);
        });
    }
};
