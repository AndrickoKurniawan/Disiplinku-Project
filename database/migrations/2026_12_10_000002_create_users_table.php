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
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guru_id')
                ->nullable()
                ->unique()
                ->constrained('guru')
                ->nullOnDelete();
            $table->string('nama_lengkap', 150);
            $table->string('username', 60)->unique();
            $table->string('email', 120)->nullable()->unique();
            $table->string('password_hash');
            $table->enum('role', ['admin', 'guru_mapel', 'wali_kelas', 'bk', 'kepala_sekolah']);
            $table->string('avatar_url')->nullable();
            $table->boolean('wajib_ganti_password')->default(true);
            $table->timestamp('password_diubah_pada')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamp('terakhir_login')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['role', 'aktif']);
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
