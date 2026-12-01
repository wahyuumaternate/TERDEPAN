<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FR-2.10: lampiran referensi penugasan — berkas/folder Terminal Data atau link eksternal.
     * Hak akses mengikuti penugasan, bukan td_shares.
     */
    public function up(): void
    {
        Schema::create('knj_penugasan_lampiran', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('penugasan_id')->constrained('knj_penugasan')->cascadeOnDelete();
            $table->string('jenis', 10);
            $table->foreignUuid('td_file_id')->nullable()->constrained('td_files')->nullOnDelete();
            $table->foreignUuid('td_folder_id')->nullable()->constrained('td_folders')->nullOnDelete();
            $table->string('url', 2048)->nullable();
            $table->string('judul');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        DB::statement("ALTER TABLE knj_penugasan_lampiran ADD CONSTRAINT knj_penugasan_lampiran_jenis_check CHECK (jenis IN ('berkas', 'folder', 'link'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('knj_penugasan_lampiran');
    }
};
