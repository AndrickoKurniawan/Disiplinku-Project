<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_sekolah', function (Blueprint $table): void {
            if (! Schema::hasColumn('pengaturan_sekolah', 'nis')) {
                $table->string('nis', 30)->nullable()->after('nss');
            }
            if (! Schema::hasColumn('pengaturan_sekolah', 'faksimile')) {
                $table->string('faksimile', 30)->nullable()->after('telepon');
            }
            $table->string('nama_dinas', 180)->nullable()->change();
        });

        DB::table('pengaturan_sekolah')
            ->where('npsn', '10403473')
            ->whereNull('nis')
            ->update(['nis' => '200120']);
    }

    public function down(): void
    {
        Schema::table('pengaturan_sekolah', function (Blueprint $table): void {
            $drop = [];
            if (Schema::hasColumn('pengaturan_sekolah', 'nis')) {
                $drop[] = 'nis';
            }
            if (Schema::hasColumn('pengaturan_sekolah', 'faksimile')) {
                $drop[] = 'faksimile';
            }
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};