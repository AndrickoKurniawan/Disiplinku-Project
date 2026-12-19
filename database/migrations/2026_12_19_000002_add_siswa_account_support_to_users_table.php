<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah dukungan kolom siswa_id pada users serta perluas ENUM role ('siswa') pada users & user_roles.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'siswa_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreignId('siswa_id')
                    ->nullable()
                    ->unique()
                    ->after('guru_id')
                    ->constrained('siswa')
                    ->nullOnDelete();
            });
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'guru_mapel', 'wali_kelas', 'bk', 'kepala_sekolah', 'siswa') NOT NULL");
            DB::statement("ALTER TABLE user_roles MODIFY COLUMN role ENUM('admin', 'guru_mapel', 'wali_kelas', 'bk', 'kepala_sekolah', 'siswa') NOT NULL");
        } elseif (DB::getDriverName() === 'sqlite') {
            Schema::table('users', function (Blueprint $table): void {
                $table->enum('role', ['admin', 'guru_mapel', 'wali_kelas', 'bk', 'kepala_sekolah', 'siswa'])->change();
            });
            Schema::table('user_roles', function (Blueprint $table): void {
                $table->enum('role', ['admin', 'guru_mapel', 'wali_kelas', 'bk', 'kepala_sekolah', 'siswa'])->change();
            });
        }
    }

    /**
     * Kembalikan skema users & user_roles ke 5 peran staf semula.
     */
    public function down(): void
    {
        DB::table('user_roles')->where('role', 'siswa')->delete();
        DB::table('users')->where('role', 'siswa')->delete();

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE user_roles MODIFY COLUMN role ENUM('admin', 'guru_mapel', 'wali_kelas', 'bk', 'kepala_sekolah') NOT NULL");
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'guru_mapel', 'wali_kelas', 'bk', 'kepala_sekolah') NOT NULL");
        } elseif (DB::getDriverName() === 'sqlite') {
            Schema::table('user_roles', function (Blueprint $table): void {
                $table->enum('role', ['admin', 'guru_mapel', 'wali_kelas', 'bk', 'kepala_sekolah'])->change();
            });
            Schema::table('users', function (Blueprint $table): void {
                $table->enum('role', ['admin', 'guru_mapel', 'wali_kelas', 'bk', 'kepala_sekolah'])->change();
            });
        }

        if (Schema::hasColumn('users', 'siswa_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropForeign(['siswa_id']);
                $table->dropUnique(['siswa_id']);
                $table->dropColumn('siswa_id');
            });
        }
    }
};
