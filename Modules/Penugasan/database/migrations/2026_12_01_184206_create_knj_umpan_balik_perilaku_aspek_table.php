<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD FR-5.1: isi umpan balik per aspek BerAKHLAK. Aspek yang tidak diisi tidak punya baris.
     */
    public function up(): void
    {
        Schema::create('knj_umpan_balik_perilaku_aspek', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('umpan_balik_perilaku_id')->constrained('knj_umpan_balik_perilaku')->cascadeOnDelete();
            $table->string('aspek', 30);
            $table->text('umpan_balik');
            $table->timestamps();

            $table->unique(['umpan_balik_perilaku_id', 'aspek']);
        });

        DB::statement("ALTER TABLE knj_umpan_balik_perilaku_aspek ADD CONSTRAINT knj_umpan_balik_perilaku_aspek_aspek_check CHECK (aspek IN ('berorientasi_pelayanan', 'akuntabel', 'kompeten', 'harmonis', 'loyal', 'adaptif', 'kolaboratif'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('knj_umpan_balik_perilaku_aspek');
    }
};
