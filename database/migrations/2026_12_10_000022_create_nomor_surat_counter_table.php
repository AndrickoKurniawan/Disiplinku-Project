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
        Schema::create('nomor_surat_counter', function (Blueprint $table): void {
            $table->id();
            $table->string('jenis_surat', 40);
            $table->unsignedSmallInteger('tahun');
            $table->string('kode_klasifikasi', 30)->default('421.3');
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();

            $table->unique(['jenis_surat', 'tahun'], 'uq_counter_jenis_tahun');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nomor_surat_counter');
    }
};
