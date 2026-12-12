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
        Schema::create('kasus_siswa', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kasus_id')
                ->constrained('kasus')
                ->cascadeOnDelete();
            $table->foreignId('siswa_id')
                ->constrained('siswa')
                ->cascadeOnDelete();
            $table->foreignId('kelas_id')
                ->nullable()
                ->constrained('kelas')
                ->nullOnDelete();
            $table->enum('peran', ['pelaku', 'provokator', 'terlibat', 'korban', 'saksi'])->default('pelaku');
            $table->unsignedSmallInteger('poin_dikenakan')->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['kasus_id', 'siswa_id'], 'uq_kasus_siswa');
            $table->index(['siswa_id', 'poin_dikenakan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kasus_siswa');
    }
};
