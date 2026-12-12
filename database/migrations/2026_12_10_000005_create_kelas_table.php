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
        Schema::create('kelas', function (Blueprint $table): void {
            $table->id();
            $table->string('tahun_ajaran', 9);
            $table->unsignedTinyInteger('tingkat');
            $table->string('nama_kelas', 30);
            $table->foreignId('wali_kelas_id')
                ->nullable()
                ->constrained('guru')
                ->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['tahun_ajaran', 'nama_kelas'], 'uq_kelas_ta_nama');
            $table->index(['tahun_ajaran', 'tingkat']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
