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
        Schema::create('jenis_pelanggaran', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama_jenis', 200);
            $table->text('deskripsi')->nullable();
            $table->enum('kriteria', ['ringan', 'sedang', 'berat', 'do']);
            $table->unsignedSmallInteger('bobot_poin');
            $table->text('hukuman_tambahan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['kriteria', 'aktif']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jenis_pelanggaran');
    }
};
