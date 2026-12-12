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
        Schema::create('kasus', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_kasus', 30)->unique();
            $table->foreignId('semester_id')
                ->constrained('semester')
                ->restrictOnDelete();
            $table->foreignId('jenis_pelanggaran_id')
                ->constrained('jenis_pelanggaran')
                ->restrictOnDelete();
            $table->foreignId('pengampu_id')
                ->nullable()
                ->constrained('pengampu')
                ->nullOnDelete();
            $table->date('tanggal_kejadian');
            $table->time('waktu_kejadian')->nullable();
            $table->enum('lokasi_kejadian', ['dalam_kelas', 'luar_kelas', 'luar_sekolah'])->default('dalam_kelas');
            $table->string('detail_lokasi', 150)->nullable();
            $table->text('kronologi');
            $table->text('hukuman_langsung_diberikan')->nullable();
            $table->foreignId('dilaporkan_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('ditangani_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->enum('status', ['baru', 'diproses', 'selesai', 'dibatalkan'])->default('baru');
            $table->timestamps();

            $table->index(['semester_id', 'tanggal_kejadian']);
            $table->index(['status', 'lokasi_kejadian']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kasus');
    }
};
