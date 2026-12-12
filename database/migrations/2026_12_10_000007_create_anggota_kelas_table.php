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
        Schema::create('anggota_kelas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kelas_id')
                ->constrained('kelas')
                ->cascadeOnDelete();
            $table->foreignId('siswa_id')
                ->constrained('siswa')
                ->cascadeOnDelete();
            $table->string('tahun_ajaran', 9);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['kelas_id', 'siswa_id'], 'uq_anggota_kelas_siswa');
            $table->unique(['siswa_id', 'tahun_ajaran'], 'uq_anggota_siswa_ta');
            $table->index(['tahun_ajaran', 'kelas_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('anggota_kelas');
    }
};
