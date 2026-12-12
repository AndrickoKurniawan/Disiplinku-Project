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
        Schema::create('tindak_lanjut', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kasus_id')
                ->constrained('kasus')
                ->cascadeOnDelete();
            $table->foreignId('ditangani_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->date('tanggal_tindakan');
            $table->enum('jenis_tindakan', [
                'teguran_lisan',
                'peringatan_tertulis',
                'konseling_individu',
                'konseling_kelompok',
                'pemanggilan_ortu',
                'perjanjian_tertulis',
                'skorsing',
                'home_visit',
                'musyawarah',
                'lainnya',
            ])->default('konseling_individu');
            $table->text('uraian_tindakan');
            $table->text('hasil_tindakan')->nullable();
            $table->string('tindak_lanjut_berikutnya', 255)->nullable();
            $table->timestamps();

            $table->index(['kasus_id', 'tanggal_tindakan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tindak_lanjut');
    }
};
