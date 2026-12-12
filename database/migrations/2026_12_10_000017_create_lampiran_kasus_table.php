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
        Schema::create('lampiran_kasus', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kasus_id')
                ->constrained('kasus')
                ->cascadeOnDelete();
            $table->string('nama_file', 200);
            $table->string('file_path', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('ukuran_byte')->nullable();
            $table->enum('jenis_lampiran', [
                'bukti_kejadian',
                'berita_acara',
                'surat_perjanjian',
                'surat_perjanjian_bermaterai',
                'lainnya',
            ])->default('bukti_kejadian');
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('diunggah_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index('kasus_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lampiran_kasus');
    }
};
