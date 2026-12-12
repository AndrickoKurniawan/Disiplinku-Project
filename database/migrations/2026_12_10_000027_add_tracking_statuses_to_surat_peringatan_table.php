<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE surat_peringatan MODIFY COLUMN status ENUM('draft', 'menunggu_kepsek', 'diterbitkan', 'diserahkan', 'disampaikan', 'ditandatangani', 'dibatalkan') NOT NULL DEFAULT 'diterbitkan'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE surat_peringatan SET status = 'disampaikan' WHERE status IN ('diserahkan', 'ditandatangani')");
            DB::statement("ALTER TABLE surat_peringatan MODIFY COLUMN status ENUM('draft', 'menunggu_kepsek', 'diterbitkan', 'disampaikan', 'dibatalkan') NOT NULL DEFAULT 'diterbitkan'");
        }
    }
};
