<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * BR-2a: deadline menjadi tanggal + jam (WIT). Data lama dipetakan ke 23:59:59, bukan
     * 00:00:00, supaya tugas yang masih berjalan tidak langsung tertandai Terlambat.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE knj_penugasan
              ALTER COLUMN tanggal_selesai TYPE timestamp(0) without time zone USING (tanggal_selesai + time '23:59:59'),
              ALTER COLUMN deadline_terbaru TYPE timestamp(0) without time zone USING (deadline_terbaru + time '23:59:59')
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE knj_perpanjangan_waktu
              ALTER COLUMN deadline_lama TYPE timestamp(0) without time zone USING (deadline_lama + time '23:59:59'),
              ALTER COLUMN deadline_diminta TYPE timestamp(0) without time zone USING (deadline_diminta + time '23:59:59'),
              ALTER COLUMN deadline_disetujui TYPE timestamp(0) without time zone USING (deadline_disetujui + time '23:59:59')
            SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE knj_penugasan
              ALTER COLUMN tanggal_selesai TYPE date USING (tanggal_selesai::date),
              ALTER COLUMN deadline_terbaru TYPE date USING (deadline_terbaru::date)
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE knj_perpanjangan_waktu
              ALTER COLUMN deadline_lama TYPE date USING (deadline_lama::date),
              ALTER COLUMN deadline_diminta TYPE date USING (deadline_diminta::date),
              ALTER COLUMN deadline_disetujui TYPE date USING (deadline_disetujui::date)
            SQL);
    }
};
