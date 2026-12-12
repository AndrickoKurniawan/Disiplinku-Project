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
        Schema::create('pengampu', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guru_id')
                ->constrained('guru')
                ->restrictOnDelete();
            $table->foreignId('mapel_id')
                ->constrained('mapel')
                ->restrictOnDelete();
            $table->foreignId('kelas_id')
                ->constrained('kelas')
                ->cascadeOnDelete();
            $table->foreignId('semester_id')
                ->constrained('semester')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('jam_per_minggu')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['kelas_id', 'mapel_id', 'semester_id'], 'uq_pengampu_kelas_mapel_smt');
            $table->index(['guru_id', 'semester_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengampu');
    }
};
