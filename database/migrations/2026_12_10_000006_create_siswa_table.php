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
        Schema::create('siswa', function (Blueprint $table): void {
            $table->id();
            $table->string('nis', 30)->unique();
            $table->string('nisn', 20)->nullable()->unique();
            $table->string('nama_siswa', 150);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->text('alamat')->nullable();
            $table->string('nama_ortu', 150)->nullable();
            $table->string('hubungan_wali', 50)->nullable();
            $table->string('no_hp_ortu', 25)->nullable();
            $table->string('pekerjaan_ortu', 100)->nullable();
            $table->string('foto_url')->nullable();
            $table->enum('status_siswa', ['aktif', 'pindah', 'lulus', 'keluar'])->default('aktif')->index();
            $table->timestamps();

            $table->index('nama_siswa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('siswa');
    }
};
