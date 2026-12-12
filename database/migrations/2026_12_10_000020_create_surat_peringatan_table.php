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
        Schema::create('surat_peringatan', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor_surat', 100)->unique();
            $table->enum('jalur', ['alfa', 'poin']);
            $table->foreignId('siswa_id')
                ->constrained('siswa')
                ->cascadeOnDelete();
            $table->foreignId('kelas_id')
                ->nullable()
                ->constrained('kelas')
                ->nullOnDelete();
            $table->foreignId('semester_id')
                ->nullable()
                ->constrained('semester')
                ->nullOnDelete();
            $table->string('tahun_ajaran', 9);
            $table->foreignId('mapel_id')
                ->nullable()
                ->constrained('mapel')
                ->nullOnDelete();
            $table->foreignId('aturan_sp_id')
                ->nullable()
                ->constrained('aturan_sp')
                ->nullOnDelete();
            $table->foreignId('aturan_sanksi_poin_id')
                ->nullable()
                ->constrained('aturan_sanksi_poin')
                ->nullOnDelete();
            $table->unsignedTinyInteger('tingkat_sp')->nullable();
            $table->unsignedSmallInteger('jumlah_alfa_saat_terbit')->nullable();
            $table->unsignedSmallInteger('total_poin_saat_terbit')->nullable();
            $table->date('tanggal_terbit');
            $table->text('alasan_ringkas')->nullable();
            $table->text('catatan_internal')->nullable();
            $table->boolean('perlu_materai')->default(false);
            $table->date('skorsing_mulai')->nullable();
            $table->date('skorsing_selesai')->nullable();
            $table->enum('status', ['draft', 'menunggu_kepsek', 'diterbitkan', 'disampaikan', 'dibatalkan'])
                ->default('diterbitkan');
            $table->foreignId('dibuat_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('disetujui_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('disetujui_pada')->nullable();
            $table->text('catatan_kepsek')->nullable();
            $table->timestamps();

            $table->index(['siswa_id', 'jalur', 'status']);
            $table->index(['siswa_id', 'semester_id', 'mapel_id', 'tingkat_sp'], 'idx_sp_alfa_lookup');
            $table->index(['siswa_id', 'tahun_ajaran', 'aturan_sanksi_poin_id'], 'idx_sp_poin_lookup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_peringatan');
    }
};
