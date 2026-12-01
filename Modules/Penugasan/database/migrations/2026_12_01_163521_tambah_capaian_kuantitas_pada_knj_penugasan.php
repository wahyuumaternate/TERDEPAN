<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD FR-3.4: capaian kuantitas yang dilaporkan pegawai saat mengajukan Selesai.
     */
    public function up(): void
    {
        Schema::table('knj_penugasan', function (Blueprint $table) {
            $table->decimal('capaian_kuantitas', 10, 2)->nullable()->after('satuan');
        });
    }

    public function down(): void
    {
        Schema::table('knj_penugasan', function (Blueprint $table) {
            $table->dropColumn('capaian_kuantitas');
        });
    }
};
