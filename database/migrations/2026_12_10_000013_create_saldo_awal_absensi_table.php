<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('saldo_awal_absensi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('siswa_id')
                ->constrained('siswa')
                ->cascadeOnDelete();
            $table->foreignId('mapel_id')
                ->constrained('mapel')
                ->cascadeOnDelete();
            $table->foreignId('semester_id')
                ->constrained('semester')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('sakit')->default(0);
            $table->unsignedSmallInteger('izin')->default(0);
            $table->unsignedSmallInteger('alfa')->default(0);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['siswa_id', 'mapel_id', 'semester_id'], 'uq_saldo_awal_siswa_mapel_smt');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saldo_awal_absensi');
    }
};
