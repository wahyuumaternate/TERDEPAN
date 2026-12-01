<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Salinan SKP pegawai dari e-Kinerja BKN beserta RHK, indikator, ekspektasi
     * perilaku, dan rencana aksi bulanan (PRD E1, plan docs/plan/prd-kinerja/01).
     */
    public function up(): void
    {
        Schema::create('knj_skp', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('pegawai_id')->constrained('users');
            $table->foreignId('pejabat_penilai_id')->constrained('users');
            $table->smallInteger('tahun');
            $table->unsignedTinyInteger('versi')->default(1);
            $table->boolean('is_aktif')->default(true);
            $table->date('periode_mulai');
            $table->date('periode_selesai');
            $table->enum('status', ['draf', 'sesuai_ekinerja'])->default('draf');
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users');
            $table->timestamp('diperiksa_at')->nullable();
            $table->text('catatan_pemeriksa')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['pegawai_id', 'tahun', 'versi']);
            $table->index(['pejabat_penilai_id', 'tahun']);
        });

        DB::statement('CREATE UNIQUE INDEX knj_skp_satu_aktif_per_tahun ON knj_skp (pegawai_id, tahun) WHERE is_aktif AND deleted_at IS NULL');

        Schema::create('knj_skp_ekspektasi_perilaku', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('skp_id')->constrained('knj_skp')->cascadeOnDelete();
            $table->enum('aspek', [
                'berorientasi_pelayanan', 'akuntabel', 'kompeten', 'harmonis', 'loyal', 'adaptif', 'kolaboratif',
            ]);
            $table->text('ekspektasi');
            $table->timestamps();

            $table->unique(['skp_id', 'aspek']);
        });

        Schema::create('knj_rhk', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('skp_id')->constrained('knj_skp')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan');
            $table->enum('jenis', ['utama', 'tambahan'])->default('utama');
            $table->text('teks_rhk');
            $table->text('rhk_atasan_diintervensi')->nullable();
            $table->timestamps();

            $table->index(['skp_id', 'urutan']);
        });

        Schema::create('knj_rhk_indikator', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rhk_id')->constrained('knj_rhk')->cascadeOnDelete();
            $table->enum('aspek', ['kuantitas', 'kualitas', 'waktu']);
            $table->text('teks_indikator');
            $table->string('target');
            $table->timestamps();
        });

        Schema::create('knj_rencana_aksi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rhk_id')->constrained('knj_rhk')->cascadeOnDelete();
            $table->smallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->text('uraian');
            $table->decimal('target_kuantitas', 10, 2)->nullable();
            $table->string('satuan', 30)->nullable();
            $table->timestamps();

            $table->index(['rhk_id', 'tahun', 'bulan']);
        });

        DB::statement('ALTER TABLE knj_rencana_aksi ADD CONSTRAINT knj_rencana_aksi_bulan_check CHECK (bulan BETWEEN 1 AND 12)');
    }

    public function down(): void
    {
        Schema::dropIfExists('knj_rencana_aksi');
        Schema::dropIfExists('knj_rhk_indikator');
        Schema::dropIfExists('knj_rhk');
        Schema::dropIfExists('knj_skp_ekspektasi_perilaku');
        Schema::dropIfExists('knj_skp');
    }
};
