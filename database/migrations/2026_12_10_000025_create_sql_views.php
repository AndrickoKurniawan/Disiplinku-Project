<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->upSqlite();

            return;
        }

        DB::statement("
            CREATE OR REPLACE VIEW v_rekap_mapel_semester AS
            SELECT
                pg.id AS pengampu_id,
                sm.id AS semester_id,
                sm.tahun_ajaran,
                sm.semester,
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                k.wali_kelas_id,
                m.id AS mapel_id,
                m.kode_mapel,
                m.nama_mapel,
                g.id AS guru_id,
                g.nama_lengkap AS nama_guru,
                s.id AS siswa_id,
                s.nis,
                s.nisn,
                s.nama_siswa,
                s.jenis_kelamin,
                COUNT(DISTINCT pt.id) AS total_pertemuan,
                COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0) AS sakit_tatap_muka,
                COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0) AS izin_tatap_muka,
                COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0) AS alfa_tatap_muka,
                COALESCE(sa.sakit, 0) AS saldo_sakit,
                COALESCE(sa.izin, 0) AS saldo_izin,
                COALESCE(sa.alfa, 0) AS saldo_alfa,
                (
                    COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0)
                    + COALESCE(sa.sakit, 0)
                ) AS total_sakit,
                (
                    COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0)
                    + COALESCE(sa.izin, 0)
                ) AS total_izin,
                (
                    COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0)
                    + COALESCE(sa.alfa, 0)
                ) AS total_alfa,
                GREATEST(
                    0,
                    CAST(COUNT(DISTINCT pt.id) AS SIGNED)
                    - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS SIGNED)
                ) AS total_hadir,
                CASE
                    WHEN COUNT(DISTINCT pt.id) = 0 THEN 100.00
                    ELSE ROUND(
                        (
                            GREATEST(
                                0,
                                CAST(COUNT(DISTINCT pt.id) AS SIGNED)
                                - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS SIGNED)
                            ) * 100.0
                        ) / COUNT(DISTINCT pt.id),
                        2
                    )
                END AS persentase_hadir
            FROM pengampu pg
            INNER JOIN semester sm
                ON sm.id = pg.semester_id
            INNER JOIN kelas k
                ON k.id = pg.kelas_id
            INNER JOIN mapel m
                ON m.id = pg.mapel_id
            INNER JOIN guru g
                ON g.id = pg.guru_id
            INNER JOIN anggota_kelas ak
                ON ak.kelas_id = pg.kelas_id
                AND ak.aktif = 1
            INNER JOIN siswa s
                ON s.id = ak.siswa_id
            LEFT JOIN pertemuan pt
                ON pt.pengampu_id = pg.id
            LEFT JOIN absensi ab
                ON ab.pertemuan_id = pt.id
                AND ab.siswa_id = s.id
            LEFT JOIN saldo_awal_absensi sa
                ON sa.siswa_id = s.id
                AND sa.mapel_id = pg.mapel_id
                AND sa.semester_id = pg.semester_id
            GROUP BY
                pg.id,
                sm.id,
                sm.tahun_ajaran,
                sm.semester,
                k.id,
                k.nama_kelas,
                k.tingkat,
                k.wali_kelas_id,
                m.id,
                m.kode_mapel,
                m.nama_mapel,
                g.id,
                g.nama_lengkap,
                s.id,
                s.nis,
                s.nisn,
                s.nama_siswa,
                s.jenis_kelamin,
                sa.sakit,
                sa.izin,
                sa.alfa
        ");

        DB::statement("
            CREATE OR REPLACE VIEW v_rekap_bulanan_mapel AS
            SELECT
                pg.id AS pengampu_id,
                sm.id AS semester_id,
                sm.tahun_ajaran,
                sm.semester,
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                k.wali_kelas_id,
                m.id AS mapel_id,
                m.kode_mapel,
                m.nama_mapel,
                g.id AS guru_id,
                g.nama_lengkap AS nama_guru,
                s.id AS siswa_id,
                s.nis,
                s.nisn,
                s.nama_siswa,
                s.jenis_kelamin,
                YEAR(pt.tanggal) AS tahun,
                MONTH(pt.tanggal) AS bulan,
                COUNT(DISTINCT pt.id) AS total_pertemuan,
                GREATEST(
                    0,
                    CAST(COUNT(DISTINCT pt.id) AS SIGNED)
                    - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS SIGNED)
                ) AS total_hadir,
                COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0) AS total_sakit,
                COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0) AS total_izin,
                COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0) AS total_alfa
            FROM pengampu pg
            INNER JOIN semester sm
                ON sm.id = pg.semester_id
            INNER JOIN kelas k
                ON k.id = pg.kelas_id
            INNER JOIN mapel m
                ON m.id = pg.mapel_id
            INNER JOIN guru g
                ON g.id = pg.guru_id
            INNER JOIN anggota_kelas ak
                ON ak.kelas_id = pg.kelas_id
                AND ak.aktif = 1
            INNER JOIN siswa s
                ON s.id = ak.siswa_id
            LEFT JOIN pertemuan pt
                ON pt.pengampu_id = pg.id
            LEFT JOIN absensi ab
                ON ab.pertemuan_id = pt.id
                AND ab.siswa_id = s.id
            GROUP BY
                pg.id,
                sm.id,
                sm.tahun_ajaran,
                sm.semester,
                k.id,
                k.nama_kelas,
                k.tingkat,
                k.wali_kelas_id,
                m.id,
                m.kode_mapel,
                m.nama_mapel,
                g.id,
                g.nama_lengkap,
                s.id,
                s.nis,
                s.nisn,
                s.nama_siswa,
                s.jenis_kelamin,
                YEAR(pt.tanggal),
                MONTH(pt.tanggal)
        ");

        DB::statement("
            CREATE OR REPLACE VIEW v_perlu_sp AS
            SELECT
                r.pengampu_id,
                r.semester_id,
                r.tahun_ajaran,
                r.semester,
                r.kelas_id,
                r.nama_kelas,
                r.tingkat,
                r.wali_kelas_id,
                r.mapel_id,
                r.kode_mapel,
                r.nama_mapel,
                r.guru_id,
                r.nama_guru,
                r.siswa_id,
                r.nis,
                r.nisn,
                r.nama_siswa,
                r.jenis_kelamin,
                r.total_pertemuan,
                r.total_hadir,
                r.total_sakit,
                r.total_izin,
                r.total_alfa,
                r.persentase_hadir,
                asp.id AS aturan_sp_id,
                asp.tingkat_sp,
                asp.nama_sp,
                asp.batas_alfa,
                asp.perlu_panggilan_ortu,
                asp.tindakan,
                (
                    CAST(r.total_alfa AS SIGNED)
                    - CAST(asp.batas_alfa AS SIGNED)
                ) AS selisih_alfa
            FROM v_rekap_mapel_semester r
            INNER JOIN aturan_sp asp
                ON asp.aktif = 1
                AND r.total_alfa >= asp.batas_alfa
            WHERE asp.tingkat_sp = (
                SELECT MAX(a2.tingkat_sp)
                FROM aturan_sp a2
                WHERE a2.aktif = 1
                  AND r.total_alfa >= a2.batas_alfa
            )
            AND NOT EXISTS (
                SELECT 1
                FROM surat_peringatan sp
                WHERE sp.siswa_id = r.siswa_id
                  AND sp.mapel_id = r.mapel_id
                  AND sp.semester_id = r.semester_id
                  AND sp.jalur = 'alfa'
                  AND sp.status <> 'dibatalkan'
                  AND COALESCE(sp.tingkat_sp, 0) >= asp.tingkat_sp
            )
        ");

        DB::statement("
            CREATE OR REPLACE VIEW v_poin_pelanggaran_tahunan AS
            SELECT
                s.id AS siswa_id,
                s.nis,
                s.nisn,
                s.nama_siswa,
                s.jenis_kelamin,
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                k.wali_kelas_id,
                ak.tahun_ajaran,
                COUNT(
                    DISTINCT CASE
                        WHEN ks.peran IN ('pelaku', 'provokator', 'terlibat') THEN ks.kasus_id
                        ELSE NULL
                    END
                ) AS jumlah_kasus,
                COALESCE(SUM(ks.poin_dikenakan), 0) AS total_poin_mentah,
                COALESCE(
                    (SELECT ps.poin_maksimal_tahunan FROM pengaturan_sekolah ps ORDER BY ps.id ASC LIMIT 1),
                    125
                ) AS batas_poin_maksimal,
                LEAST(
                    COALESCE(
                        (SELECT ps.poin_maksimal_tahunan FROM pengaturan_sekolah ps ORDER BY ps.id ASC LIMIT 1),
                        125
                    ),
                    COALESCE(SUM(ks.poin_dikenakan), 0)
                ) AS total_poin,
                GREATEST(
                    0,
                    CAST(
                        COALESCE(
                            (SELECT ps.poin_maksimal_tahunan FROM pengaturan_sekolah ps ORDER BY ps.id ASC LIMIT 1),
                            125
                        ) AS SIGNED
                    )
                    - CAST(COALESCE(SUM(ks.poin_dikenakan), 0) AS SIGNED)
                ) AS sisa_poin,
                CASE
                    WHEN COALESCE(SUM(ks.poin_dikenakan), 0) >= 100 THEN 'kritis'
                    WHEN COALESCE(SUM(ks.poin_dikenakan), 0) >= 75 THEN 'sp1'
                    WHEN COALESCE(SUM(ks.poin_dikenakan), 0) >= 30 THEN 'perhatian'
                    ELSE 'aman'
                END AS kategori_status
            FROM anggota_kelas ak
            INNER JOIN siswa s
                ON s.id = ak.siswa_id
            INNER JOIN kelas k
                ON k.id = ak.kelas_id
            LEFT JOIN (
                kasus_siswa ks
                INNER JOIN kasus ka
                    ON ka.id = ks.kasus_id
                    AND ka.status <> 'dibatalkan'
                INNER JOIN semester sm
                    ON sm.id = ka.semester_id
            )
                ON ks.siswa_id = s.id
                AND sm.tahun_ajaran = ak.tahun_ajaran
            WHERE ak.aktif = 1
            GROUP BY
                s.id,
                s.nis,
                s.nisn,
                s.nama_siswa,
                s.jenis_kelamin,
                k.id,
                k.nama_kelas,
                k.tingkat,
                k.wali_kelas_id,
                ak.tahun_ajaran
        ");

        DB::statement("
            CREATE OR REPLACE VIEW v_perlu_sanksi_poin AS
            SELECT
                vp.siswa_id,
                vp.nis,
                vp.nisn,
                vp.nama_siswa,
                vp.jenis_kelamin,
                vp.kelas_id,
                vp.nama_kelas,
                vp.tingkat,
                vp.wali_kelas_id,
                vp.tahun_ajaran,
                vp.jumlah_kasus,
                vp.total_poin_mentah,
                vp.batas_poin_maksimal,
                vp.total_poin,
                vp.sisa_poin,
                vp.kategori_status,
                asp.id AS aturan_sanksi_poin_id,
                asp.jenjang,
                asp.nama_sanksi,
                asp.batas_poin,
                asp.tingkat_sp,
                asp.penanggung_jawab,
                asp.perlu_panggilan_ortu,
                asp.perlu_perjanjian,
                asp.perlu_materai,
                asp.durasi_skorsing_hari,
                asp.perlu_persetujuan_kepsek,
                asp.tindakan,
                (
                    CAST(vp.total_poin AS SIGNED)
                    - CAST(asp.batas_poin AS SIGNED)
                ) AS selisih_poin
            FROM v_poin_pelanggaran_tahunan vp
            INNER JOIN aturan_sanksi_poin asp
                ON asp.aktif = 1
                AND vp.total_poin >= asp.batas_poin
            WHERE asp.batas_poin = (
                SELECT MAX(a2.batas_poin)
                FROM aturan_sanksi_poin a2
                WHERE a2.aktif = 1
                  AND vp.total_poin >= a2.batas_poin
            )
            AND NOT EXISTS (
                SELECT 1
                FROM surat_peringatan sp
                LEFT JOIN aturan_sanksi_poin asp_issued
                    ON asp_issued.id = sp.aturan_sanksi_poin_id
                WHERE sp.siswa_id = vp.siswa_id
                  AND sp.tahun_ajaran = vp.tahun_ajaran
                  AND sp.jalur = 'poin'
                  AND sp.status <> 'dibatalkan'
                  AND (
                      COALESCE(asp_issued.jenjang, 0) >= asp.jenjang
                      OR COALESCE(asp_issued.batas_poin, 0) >= asp.batas_poin
                      OR (
                          asp.tingkat_sp IS NOT NULL
                          AND COALESCE(sp.tingkat_sp, 0) >= asp.tingkat_sp
                      )
                  )
            )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_perlu_sanksi_poin');
        DB::statement('DROP VIEW IF EXISTS v_poin_pelanggaran_tahunan');
        DB::statement('DROP VIEW IF EXISTS v_perlu_sp');
        DB::statement('DROP VIEW IF EXISTS v_rekap_bulanan_mapel');
        DB::statement('DROP VIEW IF EXISTS v_rekap_mapel_semester');
    }

    /**
     * Definisi view ekuivalen khusus pengujian SQLite tanpa mengubah SQL MariaDB/MySQL produksi.
     */
    private function upSqlite(): void
    {
        DB::statement('PRAGMA legacy_alter_table = ON');
        $this->down();

        DB::statement("
            CREATE VIEW v_rekap_mapel_semester AS
            SELECT
                pg.id AS pengampu_id,
                sm.id AS semester_id,
                sm.tahun_ajaran,
                sm.semester,
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                k.wali_kelas_id,
                m.id AS mapel_id,
                m.kode_mapel,
                m.nama_mapel,
                g.id AS guru_id,
                g.nama_lengkap AS nama_guru,
                s.id AS siswa_id,
                s.nis,
                s.nisn,
                s.nama_siswa,
                s.jenis_kelamin,
                COUNT(DISTINCT pt.id) AS total_pertemuan,
                COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0) AS sakit_tatap_muka,
                COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0) AS izin_tatap_muka,
                COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0) AS alfa_tatap_muka,
                COALESCE(sa.sakit, 0) AS saldo_sakit,
                COALESCE(sa.izin, 0) AS saldo_izin,
                COALESCE(sa.alfa, 0) AS saldo_alfa,
                (COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0) + COALESCE(sa.sakit, 0)) AS total_sakit,
                (COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0) + COALESCE(sa.izin, 0)) AS total_izin,
                (COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0) + COALESCE(sa.alfa, 0)) AS total_alfa,
                MAX(0, CAST(COUNT(DISTINCT pt.id) AS INTEGER) - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS INTEGER)) AS total_hadir,
                CASE
                    WHEN COUNT(DISTINCT pt.id) = 0 THEN 100.00
                    ELSE ROUND((MAX(0, CAST(COUNT(DISTINCT pt.id) AS INTEGER) - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS INTEGER)) * 100.0) / COUNT(DISTINCT pt.id), 2)
                END AS persentase_hadir
            FROM pengampu pg
            INNER JOIN semester sm ON sm.id = pg.semester_id
            INNER JOIN kelas k ON k.id = pg.kelas_id
            INNER JOIN mapel m ON m.id = pg.mapel_id
            INNER JOIN guru g ON g.id = pg.guru_id
            INNER JOIN anggota_kelas ak ON ak.kelas_id = pg.kelas_id AND ak.aktif = 1
            INNER JOIN siswa s ON s.id = ak.siswa_id
            LEFT JOIN pertemuan pt ON pt.pengampu_id = pg.id
            LEFT JOIN absensi ab ON ab.pertemuan_id = pt.id AND ab.siswa_id = s.id
            LEFT JOIN saldo_awal_absensi sa ON sa.siswa_id = s.id AND sa.mapel_id = pg.mapel_id AND sa.semester_id = pg.semester_id
            GROUP BY
                pg.id, sm.id, sm.tahun_ajaran, sm.semester,
                k.id, k.nama_kelas, k.tingkat, k.wali_kelas_id,
                m.id, m.kode_mapel, m.nama_mapel,
                g.id, g.nama_lengkap,
                s.id, s.nis, s.nisn, s.nama_siswa, s.jenis_kelamin,
                sa.sakit, sa.izin, sa.alfa
        ");

        DB::statement("
            CREATE VIEW v_rekap_bulanan_mapel AS
            SELECT
                pg.id AS pengampu_id,
                sm.id AS semester_id,
                sm.tahun_ajaran,
                sm.semester,
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                k.wali_kelas_id,
                m.id AS mapel_id,
                m.kode_mapel,
                m.nama_mapel,
                g.id AS guru_id,
                g.nama_lengkap AS nama_guru,
                s.id AS siswa_id,
                s.nis,
                s.nisn,
                s.nama_siswa,
                s.jenis_kelamin,
                CAST(strftime('%Y', pt.tanggal) AS INTEGER) AS tahun,
                CAST(strftime('%m', pt.tanggal) AS INTEGER) AS bulan,
                COUNT(DISTINCT pt.id) AS total_pertemuan,
                MAX(0, CAST(COUNT(DISTINCT pt.id) AS INTEGER) - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS INTEGER)) AS total_hadir,
                COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0) AS total_sakit,
                COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0) AS total_izin,
                COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0) AS total_alfa
            FROM pengampu pg
            INNER JOIN semester sm ON sm.id = pg.semester_id
            INNER JOIN kelas k ON k.id = pg.kelas_id
            INNER JOIN mapel m ON m.id = pg.mapel_id
            INNER JOIN guru g ON g.id = pg.guru_id
            INNER JOIN anggota_kelas ak ON ak.kelas_id = pg.kelas_id AND ak.aktif = 1
            INNER JOIN siswa s ON s.id = ak.siswa_id
            LEFT JOIN pertemuan pt ON pt.pengampu_id = pg.id
            LEFT JOIN absensi ab ON ab.pertemuan_id = pt.id AND ab.siswa_id = s.id
            GROUP BY
                pg.id, sm.id, sm.tahun_ajaran, sm.semester,
                k.id, k.nama_kelas, k.tingkat, k.wali_kelas_id,
                m.id, m.kode_mapel, m.nama_mapel,
                g.id, g.nama_lengkap,
                s.id, s.nis, s.nisn, s.nama_siswa, s.jenis_kelamin,
                CAST(strftime('%Y', pt.tanggal) AS INTEGER),
                CAST(strftime('%m', pt.tanggal) AS INTEGER)
        ");

        DB::statement("
            CREATE VIEW v_perlu_sp AS
            SELECT
                r.pengampu_id, r.semester_id, r.tahun_ajaran, r.semester,
                r.kelas_id, r.nama_kelas, r.tingkat, r.wali_kelas_id,
                r.mapel_id, r.kode_mapel, r.nama_mapel,
                r.guru_id, r.nama_guru,
                r.siswa_id, r.nis, r.nisn, r.nama_siswa, r.jenis_kelamin,
                r.total_pertemuan, r.total_hadir, r.total_sakit, r.total_izin, r.total_alfa, r.persentase_hadir,
                asp.id AS aturan_sp_id, asp.tingkat_sp, asp.nama_sp, asp.batas_alfa, asp.perlu_panggilan_ortu, asp.tindakan,
                (CAST(r.total_alfa AS INTEGER) - CAST(asp.batas_alfa AS INTEGER)) AS selisih_alfa
            FROM v_rekap_mapel_semester r
            INNER JOIN aturan_sp asp ON asp.aktif = 1 AND r.total_alfa >= asp.batas_alfa
            WHERE asp.tingkat_sp = (
                SELECT MAX(a2.tingkat_sp) FROM aturan_sp a2 WHERE a2.aktif = 1 AND r.total_alfa >= a2.batas_alfa
            )
            AND NOT EXISTS (
                SELECT 1 FROM surat_peringatan sp
                WHERE sp.siswa_id = r.siswa_id
                  AND sp.mapel_id = r.mapel_id
                  AND sp.semester_id = r.semester_id
                  AND sp.jalur = 'alfa'
                  AND sp.status <> 'dibatalkan'
                  AND COALESCE(sp.tingkat_sp, 0) >= asp.tingkat_sp
            )
        ");

        DB::statement("
            CREATE VIEW v_poin_pelanggaran_tahunan AS
            SELECT
                s.id AS siswa_id, s.nis, s.nisn, s.nama_siswa, s.jenis_kelamin,
                k.id AS kelas_id, k.nama_kelas, k.tingkat, k.wali_kelas_id,
                ak.tahun_ajaran,
                COUNT(DISTINCT CASE WHEN ks.peran IN ('pelaku', 'provokator', 'terlibat') THEN ks.kasus_id ELSE NULL END) AS jumlah_kasus,
                COALESCE(SUM(ks.poin_dikenakan), 0) AS total_poin_mentah,
                COALESCE((SELECT ps.poin_maksimal_tahunan FROM pengaturan_sekolah ps ORDER BY ps.id ASC LIMIT 1), 125) AS batas_poin_maksimal,
                MIN(COALESCE((SELECT ps.poin_maksimal_tahunan FROM pengaturan_sekolah ps ORDER BY ps.id ASC LIMIT 1), 125), COALESCE(SUM(ks.poin_dikenakan), 0)) AS total_poin,
                MAX(0, CAST(COALESCE((SELECT ps.poin_maksimal_tahunan FROM pengaturan_sekolah ps ORDER BY ps.id ASC LIMIT 1), 125) AS INTEGER) - CAST(COALESCE(SUM(ks.poin_dikenakan), 0) AS INTEGER)) AS sisa_poin,
                CASE
                    WHEN COALESCE(SUM(ks.poin_dikenakan), 0) >= 100 THEN 'kritis'
                    WHEN COALESCE(SUM(ks.poin_dikenakan), 0) >= 75 THEN 'sp1'
                    WHEN COALESCE(SUM(ks.poin_dikenakan), 0) >= 30 THEN 'perhatian'
                    ELSE 'aman'
                END AS kategori_status
            FROM anggota_kelas ak
            INNER JOIN siswa s ON s.id = ak.siswa_id
            INNER JOIN kelas k ON k.id = ak.kelas_id
            LEFT JOIN (
                SELECT ks_in.siswa_id, ks_in.kasus_id, ks_in.peran, ks_in.poin_dikenakan, sm_in.tahun_ajaran
                FROM kasus_siswa ks_in
                INNER JOIN kasus ka_in ON ka_in.id = ks_in.kasus_id AND ka_in.status <> 'dibatalkan'
                INNER JOIN semester sm_in ON sm_in.id = ka_in.semester_id
            ) ks ON ks.siswa_id = s.id AND ks.tahun_ajaran = ak.tahun_ajaran
            WHERE ak.aktif = 1
            GROUP BY
                s.id, s.nis, s.nisn, s.nama_siswa, s.jenis_kelamin,
                k.id, k.nama_kelas, k.tingkat, k.wali_kelas_id, ak.tahun_ajaran
        ");

        DB::statement("
            CREATE VIEW v_perlu_sanksi_poin AS
            SELECT
                vp.siswa_id, vp.nis, vp.nisn, vp.nama_siswa, vp.jenis_kelamin,
                vp.kelas_id, vp.nama_kelas, vp.tingkat, vp.wali_kelas_id, vp.tahun_ajaran,
                vp.jumlah_kasus, vp.total_poin_mentah, vp.batas_poin_maksimal, vp.total_poin, vp.sisa_poin, vp.kategori_status,
                asp.id AS aturan_sanksi_poin_id, asp.jenjang, asp.nama_sanksi, asp.batas_poin, asp.tingkat_sp,
                asp.penanggung_jawab, asp.perlu_panggilan_ortu, asp.perlu_perjanjian, asp.perlu_materai,
                asp.durasi_skorsing_hari, asp.perlu_persetujuan_kepsek, asp.tindakan,
                (CAST(vp.total_poin AS INTEGER) - CAST(asp.batas_poin AS INTEGER)) AS selisih_poin
            FROM v_poin_pelanggaran_tahunan vp
            INNER JOIN aturan_sanksi_poin asp ON asp.aktif = 1 AND vp.total_poin >= asp.batas_poin
            WHERE asp.batas_poin = (
                SELECT MAX(a2.batas_poin) FROM aturan_sanksi_poin a2 WHERE a2.aktif = 1 AND vp.total_poin >= a2.batas_poin
            )
            AND NOT EXISTS (
                SELECT 1
                FROM surat_peringatan sp
                LEFT JOIN aturan_sanksi_poin asp_issued ON asp_issued.id = sp.aturan_sanksi_poin_id
                WHERE sp.siswa_id = vp.siswa_id
                  AND sp.tahun_ajaran = vp.tahun_ajaran
                  AND sp.jalur = 'poin'
                  AND sp.status <> 'dibatalkan'
                  AND (
                      COALESCE(asp_issued.jenjang, 0) >= asp.jenjang
                      OR COALESCE(asp_issued.batas_poin, 0) >= asp.batas_poin
                      OR (asp.tingkat_sp IS NOT NULL AND COALESCE(sp.tingkat_sp, 0) >= asp.tingkat_sp)
                  )
            )
        ");
    }
};
