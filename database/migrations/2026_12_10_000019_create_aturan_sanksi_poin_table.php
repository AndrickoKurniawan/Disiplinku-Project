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
        Schema::create('aturan_sanksi_poin', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('jenjang')->unique();
            $table->string('nama_sanksi', 120);
            $table->unsignedSmallInteger('batas_poin')->unique();
            $table->unsignedTinyInteger('tingkat_sp')->nullable();
            $table->enum('penanggung_jawab', ['wali_kelas', 'bk', 'kepala_sekolah'])->default('bk');
            $table->boolean('perlu_panggilan_ortu')->default(false);
            $table->boolean('perlu_perjanjian')->default(false);
            $table->boolean('perlu_materai')->default(false);
            $table->unsignedTinyInteger('durasi_skorsing_hari')->default(0);
            $table->boolean('perlu_persetujuan_kepsek')->default(false);
            $table->text('tindakan');
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aturan_sanksi_poin');
    }
};
