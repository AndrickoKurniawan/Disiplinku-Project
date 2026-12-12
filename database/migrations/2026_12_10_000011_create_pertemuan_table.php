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
        Schema::create('pertemuan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pengampu_id')
                ->constrained('pengampu')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('pertemuan_ke');
            $table->date('tanggal');
            $table->string('jam_ke', 20)->nullable();
            $table->string('materi', 255)->nullable();
            $table->foreignId('diinput_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['pengampu_id', 'pertemuan_ke'], 'uq_pertemuan_pengampu_ke');
            $table->index(['pengampu_id', 'tanggal']);
            $table->index('tanggal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pertemuan');
    }
};
