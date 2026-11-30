<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak audit perubahan penting pengelolaan kinerja (PRD NFR-3): pemeriksaan SKP,
     * verifikasi tugas, penetapan/perubahan penilaian, dan buka kunci periode.
     */
    public function up(): void
    {
        Schema::create('knj_jejak_audit', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuidMorphs('auditable');
            $table->string('aksi', 50);
            $table->json('nilai_lama')->nullable();
            $table->json('nilai_baru')->nullable();
            $table->text('alasan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()
                ->comment('Null untuk aksi sistem, mis. kunci periode terjadwal');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['aksi', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knj_jejak_audit');
    }
};
