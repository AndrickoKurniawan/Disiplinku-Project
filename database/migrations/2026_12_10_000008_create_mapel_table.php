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
        Schema::create('mapel', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_mapel', 20)->unique();
            $table->string('nama_mapel', 120);
            $table->string('kelompok', 50)->nullable();
            $table->unsignedTinyInteger('kkm')->nullable();
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();

            $table->index('nama_mapel');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mapel');
    }
};
