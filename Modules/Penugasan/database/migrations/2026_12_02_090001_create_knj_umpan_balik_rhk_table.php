<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD FR-6.4: umpan balik hasil kerja per RHK dalam penilaian periodik.
     */
    public function up(): void
    {
        Schema::create('knj_umpan_balik_rhk', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('penilaian_periodik_id')->constrained('knj_penilaian_periodik')->cascadeOnDelete();
            $table->foreignUuid('rhk_id')->constrained('knj_rhk')->restrictOnDelete();
            $table->text('umpan_balik');
            $table->timestamps();

            $table->unique(['penilaian_periodik_id', 'rhk_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knj_umpan_balik_rhk');
    }
};
