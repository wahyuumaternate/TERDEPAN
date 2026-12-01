<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD E6: rekap bulanan, rekomendasi rating hasil kerja (BR-5), penetapan rating &
     * predikat oleh pejabat penilai (BR-6, BR-7), dan kunci periode (BR-10).
     */
    public function up(): void
    {
        Schema::create('knj_penilaian_periodik', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('pegawai_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('penilai_id')->nullable()->constrained('users');
            $table->smallInteger('tahun');
            $table->tinyInteger('bulan');

            $table->integer('jumlah_tugas')->default(0);
            $table->integer('jumlah_tepat_waktu')->default(0);
            $table->integer('jumlah_terlambat')->default(0);
            $table->integer('jumlah_terverifikasi')->default(0);
            $table->integer('jumlah_kuantitas_tercapai')->default(0);
            $table->integer('jumlah_kualitas_di_atas')->default(0);
            $table->integer('jumlah_kualitas_sesuai')->default(0);
            $table->integer('jumlah_kualitas_di_bawah')->default(0);
            $table->integer('jumlah_revisi')->default(0);
            $table->integer('jumlah_ditolak')->default(0);
            $table->integer('jumlah_rencana_aksi')->default(0);
            $table->integer('jumlah_rencana_aksi_tanpa_realisasi')->default(0);
            $table->decimal('persentase_tepat_waktu', 5, 2)->nullable();

            $table->string('rekomendasi_rating_hasil_kerja', 30)->nullable();
            $table->boolean('rekomendasi_sementara')->default(true);
            $table->string('rekomendasi_saat_penetapan', 30)->nullable();
            $table->string('rating_hasil_kerja', 30)->nullable();
            $table->string('rating_perilaku', 30)->nullable();
            $table->string('predikat', 20)->nullable();
            $table->text('alasan_penyesuaian')->nullable();

            $table->string('status', 15)->default('berjalan');
            $table->timestamp('rekap_dihitung_at')->nullable();
            $table->timestamp('ditetapkan_at')->nullable();
            $table->timestamp('dikunci_at')->nullable();
            $table->timestamp('kunci_dibuka_at')->nullable();
            $table->boolean('is_uji_coba')->default(true);
            $table->timestamps();

            $table->unique(['pegawai_id', 'tahun', 'bulan']);
            $table->index(['tahun', 'bulan', 'status']);
            $table->index(['penilai_id', 'tahun', 'bulan']);
        });

        $rating = "'di_bawah_ekspektasi', 'sesuai_ekspektasi', 'di_atas_ekspektasi'";

        DB::statement('ALTER TABLE knj_penilaian_periodik ADD CONSTRAINT knj_penilaian_periodik_bulan_check CHECK (bulan BETWEEN 1 AND 12)');
        foreach (['rekomendasi_rating_hasil_kerja', 'rekomendasi_saat_penetapan', 'rating_hasil_kerja', 'rating_perilaku'] as $kolom) {
            DB::statement("ALTER TABLE knj_penilaian_periodik ADD CONSTRAINT knj_penilaian_periodik_{$kolom}_check CHECK ({$kolom} IN ({$rating}))");
        }
        DB::statement("ALTER TABLE knj_penilaian_periodik ADD CONSTRAINT knj_penilaian_periodik_predikat_check CHECK (predikat IN ('sangat_baik', 'baik', 'butuh_perbaikan', 'kurang', 'sangat_kurang'))");
        DB::statement("ALTER TABLE knj_penilaian_periodik ADD CONSTRAINT knj_penilaian_periodik_status_check CHECK (status IN ('berjalan', 'ditetapkan', 'dikunci'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('knj_penilaian_periodik');
    }
};
