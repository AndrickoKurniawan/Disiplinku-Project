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
        Schema::create('aturan_sp', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('tingkat_sp')->unique();
            $table->string('nama_sp', 60);
            $table->unsignedSmallInteger('batas_alfa');
            $table->boolean('perlu_panggilan_ortu')->default(false);
            $table->text('tindakan')->nullable();
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aturan_sp');
    }
};
