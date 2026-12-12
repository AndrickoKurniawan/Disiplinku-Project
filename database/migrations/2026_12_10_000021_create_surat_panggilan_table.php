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
        Schema::create('surat_panggilan', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor_surat', 100)->unique();
            $table->foreignId('siswa_id')
                ->constrained('siswa')
                ->cascadeOnDelete();
            $table->foreignId('kelas_id')
                ->nullable()
                ->constrained('kelas')
                ->nullOnDelete();
            $table->foreignId('semester_id')
                ->constrained('semester')
                ->restrictOnDelete();
            $table->foreignId('surat_peringatan_id')
                ->nullable()
                ->constrained('surat_peringatan')
                ->nullOnDelete();
            $table->foreignId('kasus_id')
                ->nullable()
                ->constrained('kasus')
                ->nullOnDelete();
            $table->date('tanggal_surat');
            $table->date('tanggal_pertemuan');
            $table->string('jam_pertemuan', 30);
            $table->string('tempat_pertemuan', 150)->default('Ruang BK SMP Negeri 2 Sungai Apit');
            $table->string('keperluan_umum', 255)->default('Konsultasi dan Pembinaan Perkembangan Siswa');
            $table->string('menghadap_kepada', 150)->nullable();
            $table->text('catatan_internal')->nullable();
            $table->enum('status', ['draft', 'diterbitkan', 'hadir', 'tidak_hadir', 'dijadwalkan_ulang', 'dibatalkan'])
                ->default('diterbitkan');
            $table->text('hasil_pertemuan')->nullable();
            $table->foreignId('dibuat_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['siswa_id', 'semester_id']);
            $table->index(['tanggal_pertemuan', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_panggilan');
    }
};
