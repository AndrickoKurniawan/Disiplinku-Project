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
        Schema::create('absensi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pertemuan_id')
                ->constrained('pertemuan')
                ->cascadeOnDelete();
            $table->foreignId('siswa_id')
                ->constrained('siswa')
                ->cascadeOnDelete();
            $table->enum('status', ['H', 'S', 'I', 'A'])->default('H');
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamps();

            $table->unique(['pertemuan_id', 'siswa_id'], 'uq_absensi_pertemuan_siswa');
            $table->index(['siswa_id', 'status']);
            $table->index(['pertemuan_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi');
    }
};
