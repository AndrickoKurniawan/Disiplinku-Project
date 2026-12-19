<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(<<<'SQL'
CREATE OR REPLACE VIEW v_rekap_mapel_semester AS
SELECT
    pg.id AS pengampu_id,
    sm.id AS semester_id,
    sm.tahun_ajaran AS tahun_ajaran,
    sm.semester AS semester,
    k.id AS kelas_id,
    k.nama_kelas AS nama_kelas,
    k.tingkat AS tingkat,
    k.wali_kelas_id AS wali_kelas_id,
    m.id AS mapel_id,
    m.kode_mapel AS kode_mapel,
    m.nama_mapel AS nama_mapel,
    g.id AS guru_id,
    g.nama_lengkap AS nama_guru,
    s.id AS siswa_id,
    s.nis AS nis,
    s.nisn AS nisn,
    s.nama_siswa AS nama_siswa,
    s.jenis_kelamin AS jenis_kelamin,
    COUNT(DISTINCT pt.id) AS total_pertemuan,
    COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0) AS sakit_tatap_muka,
    COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0) AS izin_tatap_muka,
    COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0) AS alfa_tatap_muka,
    0 AS saldo_sakit,
    0 AS saldo_izin,
    0 AS saldo_alfa,
    COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0) AS total_sakit,
    COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0) AS total_izin,
    COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0) AS total_alfa,
    GREATEST(0, CAST(COUNT(DISTINCT pt.id) AS SIGNED) - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS SIGNED)) AS total_hadir,
    CASE
        WHEN COUNT(DISTINCT pt.id) = 0 THEN 100.00
        ELSE ROUND((GREATEST(0, CAST(COUNT(DISTINCT pt.id) AS SIGNED) - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS SIGNED)) * 100.0) / COUNT(DISTINCT pt.id), 2)
    END AS persentase_hadir
FROM pengampu pg
JOIN semester sm ON sm.id = pg.semester_id
JOIN kelas k ON k.id = pg.kelas_id
JOIN mapel m ON m.id = pg.mapel_id
JOIN guru g ON g.id = pg.guru_id
JOIN anggota_kelas ak ON ak.kelas_id = pg.kelas_id AND ak.aktif = 1
JOIN siswa s ON s.id = ak.siswa_id
LEFT JOIN pertemuan pt ON pt.pengampu_id = pg.id
LEFT JOIN absensi ab ON ab.pertemuan_id = pt.id AND ab.siswa_id = s.id
GROUP BY
    pg.id, sm.id, sm.tahun_ajaran, sm.semester,
    k.id, k.nama_kelas, k.tingkat, k.wali_kelas_id,
    m.id, m.kode_mapel, m.nama_mapel,
    g.id, g.nama_lengkap,
    s.id, s.nis, s.nisn, s.nama_siswa, s.jenis_kelamin
SQL);
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS v_rekap_mapel_semester');
            DB::statement(<<<'SQL'
CREATE VIEW v_rekap_mapel_semester AS
SELECT
    pg.id AS pengampu_id,
    sm.id AS semester_id,
    sm.tahun_ajaran AS tahun_ajaran,
    sm.semester AS semester,
    k.id AS kelas_id,
    k.nama_kelas AS nama_kelas,
    k.tingkat AS tingkat,
    k.wali_kelas_id AS wali_kelas_id,
    m.id AS mapel_id,
    m.kode_mapel AS kode_mapel,
    m.nama_mapel AS nama_mapel,
    g.id AS guru_id,
    g.nama_lengkap AS nama_guru,
    s.id AS siswa_id,
    s.nis AS nis,
    s.nisn AS nisn,
    s.nama_siswa AS nama_siswa,
    s.jenis_kelamin AS jenis_kelamin,
    COUNT(DISTINCT pt.id) AS total_pertemuan,
    COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0) AS sakit_tatap_muka,
    COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0) AS izin_tatap_muka,
    COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0) AS alfa_tatap_muka,
    0 AS saldo_sakit,
    0 AS saldo_izin,
    0 AS saldo_alfa,
    COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0) AS total_sakit,
    COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0) AS total_izin,
    COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0) AS total_alfa,
    MAX(0, CAST(COUNT(DISTINCT pt.id) AS INTEGER) - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS INTEGER)) AS total_hadir,
    CASE
        WHEN COUNT(DISTINCT pt.id) = 0 THEN 100.00
        ELSE ROUND((MAX(0, CAST(COUNT(DISTINCT pt.id) AS INTEGER) - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS INTEGER)) * 100.0) / COUNT(DISTINCT pt.id), 2)
    END AS persentase_hadir
FROM pengampu pg
JOIN semester sm ON sm.id = pg.semester_id
JOIN kelas k ON k.id = pg.kelas_id
JOIN mapel m ON m.id = pg.mapel_id
JOIN guru g ON g.id = pg.guru_id
JOIN anggota_kelas ak ON ak.kelas_id = pg.kelas_id AND ak.aktif = 1
JOIN siswa s ON s.id = ak.siswa_id
LEFT JOIN pertemuan pt ON pt.pengampu_id = pg.id
LEFT JOIN absensi ab ON ab.pertemuan_id = pt.id AND ab.siswa_id = s.id
GROUP BY
    pg.id, sm.id, sm.tahun_ajaran, sm.semester,
    k.id, k.nama_kelas, k.tingkat, k.wali_kelas_id,
    m.id, m.kode_mapel, m.nama_mapel,
    g.id, g.nama_lengkap,
    s.id, s.nis, s.nisn, s.nama_siswa, s.jenis_kelamin
SQL);
        }

        Schema::dropIfExists('saldo_awal_absensi');
    }

    public function down(): void
    {
        if (! Schema::hasTable('saldo_awal_absensi')) {
            Schema::create('saldo_awal_absensi', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('semester_id')->constrained('semester')->cascadeOnDelete();
                $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
                $table->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
                $table->unsignedInteger('sakit')->default(0);
                $table->unsignedInteger('izin')->default(0);
                $table->unsignedInteger('alfa')->default(0);
                $table->string('catatan')->nullable();
                $table->timestamps();
                $table->unique(['semester_id', 'siswa_id', 'mapel_id'], 'saldo_awal_absensi_unik');
            });
        }
    }
};
