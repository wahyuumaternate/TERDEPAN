<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD FR-3.2: bukti dukung boleh berupa link berjudul selain berkas Terminal Data.
     * `is_internal` menandai bukti yang tidak ikut ditampilkan di link bukti dukung (E7).
     */
    public function up(): void
    {
        Schema::table('knj_penugasan_eviden', function (Blueprint $table) {
            $table->uuid('td_file_id')->nullable()->change();
            $table->string('jenis', 10)->default('berkas')->after('penugasan_id');
            $table->string('url', 2048)->nullable()->after('td_file_id');
            $table->string('judul')->nullable()->after('url');
            $table->boolean('is_internal')->default(false)->after('judul');
        });

        DB::statement("ALTER TABLE knj_penugasan_eviden ADD CONSTRAINT knj_penugasan_eviden_jenis_check CHECK (jenis IN ('berkas', 'link'))");
        DB::statement("ALTER TABLE knj_penugasan_eviden ADD CONSTRAINT knj_penugasan_eviden_isi_check CHECK ((jenis = 'berkas' AND td_file_id IS NOT NULL) OR (jenis = 'link' AND url IS NOT NULL))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE knj_penugasan_eviden DROP CONSTRAINT IF EXISTS knj_penugasan_eviden_isi_check');
        DB::statement('ALTER TABLE knj_penugasan_eviden DROP CONSTRAINT IF EXISTS knj_penugasan_eviden_jenis_check');
        DB::table('knj_penugasan_eviden')->where('jenis', 'link')->delete();

        Schema::table('knj_penugasan_eviden', function (Blueprint $table) {
            $table->dropColumn(['jenis', 'url', 'judul', 'is_internal']);
            $table->uuid('td_file_id')->nullable(false)->change();
        });
    }
};
