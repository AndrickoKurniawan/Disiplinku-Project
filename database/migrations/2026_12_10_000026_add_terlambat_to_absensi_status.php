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
            DB::statement("ALTER TABLE absensi MODIFY COLUMN status ENUM('H', 'S', 'I', 'A', 'T') NOT NULL DEFAULT 'H'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE absensi SET status = 'H' WHERE status = 'T'");
            DB::statement("ALTER TABLE absensi MODIFY COLUMN status ENUM('H', 'S', 'I', 'A') NOT NULL DEFAULT 'H'");
        }
    }
};
