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
        Schema::create('pengaturan_sekolah', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_sekolah', 150)->default('SMP Negeri 2 Sungai Apit');
            $table->string('npsn', 20)->default('10403473');
            $table->string('nss', 30)->nullable();
            $table->string('jenjang', 20)->default('SMP');
            $table->string('alamat_sekolah', 255)->default('Jl. Nurdin Kampung Lelang');
            $table->string('kelurahan_kampung', 100)->default('Kampung Lelang');
            $table->string('kecamatan', 100)->default('Sungai Apit');
            $table->string('kabupaten_kota', 100)->default('Kabupaten Siak');
            $table->string('provinsi', 100)->default('Riau');
            $table->string('kode_pos', 10)->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('email_sekolah', 120)->nullable();
            $table->string('website', 150)->nullable();
            $table->string('nama_instansi_induk', 180)->default('PEMERINTAH KABUPATEN SIAK');
            $table->string('nama_dinas', 180)->default('DINAS PENDIDIKAN DAN KEBUDAYAAN');
            $table->string('nama_kepala_sekolah', 150)->nullable();
            $table->string('nip_kepala_sekolah', 30)->nullable();
            $table->string('kota_surat', 100)->default('Sungai Apit');
            $table->string('kode_surat', 30)->default('SMPN2SA');
            $table->string('kode_klasifikasi_surat', 30)->default('421.3');
            $table->string('logo_sekolah_path', 255)->nullable();
            $table->string('logo_kabupaten_path', 255)->nullable();
            $table->unsignedTinyInteger('batas_hadir_min_persen')->default(75);
            $table->unsignedSmallInteger('poin_maksimal_tahunan')->default(125);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_sekolah');
    }
};
