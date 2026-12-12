<?php

namespace Database\Seeders;

use App\Models\AturanSanksiPoin;
use App\Models\AturanSp;
use Illuminate\Database\Seeder;

class AturanSanksiSeeder extends Seeder
{
    /**
     * Seed 3 tingkat aturan_sp (Jalur Alfa per Mapel) dan 5 jenjang aturan_sanksi_poin (Jalur Poin Tahunan).
     */
    public function run(): void
    {
        $daftarAturanSp = [
            [
                'tingkat_sp' => 1,
                'nama_sp' => 'Surat Peringatan 1 (SP 1)',
                'batas_alfa' => 3,
                'perlu_panggilan_ortu' => false,
                'tindakan' => 'Penerbitan Surat Peringatan 1 (SP 1) ketidakhadiran mata pelajaran serta pembinaan oleh Wali Kelas dan Guru BK.',
                'aktif' => true,
            ],
            [
                'tingkat_sp' => 2,
                'nama_sp' => 'Surat Peringatan 2 (SP 2)',
                'batas_alfa' => 6,
                'perlu_panggilan_ortu' => true,
                'tindakan' => 'Penerbitan Surat Peringatan 2 (SP 2), pemanggilan Orang Tua/Wali ke sekolah, dan konseling intensif Guru BK.',
                'aktif' => true,
            ],
            [
                'tingkat_sp' => 3,
                'nama_sp' => 'Surat Peringatan 3 (SP 3)',
                'batas_alfa' => 9,
                'perlu_panggilan_ortu' => true,
                'tindakan' => 'Penerbitan Surat Peringatan 3 (SP 3), pemanggilan Orang Tua/Wali, penandatanganan surat perjanjian, dan evaluasi bersama Kepala Sekolah.',
                'aktif' => true,
            ],
        ];

        foreach ($daftarAturanSp as $aturanSp) {
            AturanSp::updateOrCreate(
                ['tingkat_sp' => $aturanSp['tingkat_sp']],
                $aturanSp
            );
        }

        $daftarSanksiPoin = [
            [
                'jenjang' => 1,
                'nama_sanksi' => 'Peringatan Tertulis Wali Kelas',
                'batas_poin' => 30,
                'tingkat_sp' => null,
                'penanggung_jawab' => 'wali_kelas',
                'perlu_panggilan_ortu' => false,
                'perlu_perjanjian' => false,
                'perlu_materai' => false,
                'durasi_skorsing_hari' => 0,
                'perlu_persetujuan_kepsek' => false,
                'tindakan' => 'Peringatan Tertulis oleh Wali Kelas dan pembinaan langsung kepada siswa.',
                'aktif' => true,
            ],
            [
                'jenjang' => 2,
                'nama_sanksi' => 'Pemanggilan Orang Tua & Peringatan Tertulis Wali Kelas',
                'batas_poin' => 60,
                'tingkat_sp' => null,
                'penanggung_jawab' => 'wali_kelas',
                'perlu_panggilan_ortu' => true,
                'perlu_perjanjian' => false,
                'perlu_materai' => false,
                'durasi_skorsing_hari' => 0,
                'perlu_persetujuan_kepsek' => false,
                'tindakan' => 'Pemanggilan Orang Tua/Wali ke sekolah dan Peringatan Tertulis oleh Wali Kelas.',
                'aktif' => true,
            ],
            [
                'jenjang' => 3,
                'nama_sanksi' => 'Surat Peringatan 1 (SP 1) & Surat Perjanjian Tertulis',
                'batas_poin' => 75,
                'tingkat_sp' => 1,
                'penanggung_jawab' => 'bk',
                'perlu_panggilan_ortu' => true,
                'perlu_perjanjian' => true,
                'perlu_materai' => false,
                'durasi_skorsing_hari' => 0,
                'perlu_persetujuan_kepsek' => true,
                'tindakan' => 'Pemanggilan Orang Tua/Wali, penerbitan SP 1, dan Surat Perjanjian Tertulis bersama Wali Kelas dan Guru BK diketahui Kepala Sekolah.',
                'aktif' => true,
            ],
            [
                'jenjang' => 4,
                'nama_sanksi' => 'Surat Peringatan 2 (SP 2), Perjanjian Bermaterai & Skorsing 7 Hari',
                'batas_poin' => 100,
                'tingkat_sp' => 2,
                'penanggung_jawab' => 'bk',
                'perlu_panggilan_ortu' => true,
                'perlu_perjanjian' => true,
                'perlu_materai' => true,
                'durasi_skorsing_hari' => 7,
                'perlu_persetujuan_kepsek' => true,
                'tindakan' => 'Pemanggilan Orang Tua/Wali, Peringatan Terakhir (SP 2), Surat Perjanjian Bermaterai Rp10.000, dan skorsing pembinaan selama 7 hari (1 minggu).',
                'aktif' => true,
            ],
            [
                'jenjang' => 5,
                'nama_sanksi' => 'Surat Peringatan 3 (SP 3) / Musyawarah Pengembalian ke Orang Tua',
                'batas_poin' => 125,
                'tingkat_sp' => 3,
                'penanggung_jawab' => 'kepala_sekolah',
                'perlu_panggilan_ortu' => true,
                'perlu_perjanjian' => true,
                'perlu_materai' => true,
                'durasi_skorsing_hari' => 0,
                'perlu_persetujuan_kepsek' => true,
                'tindakan' => 'Musyawarah resmi Wali Kelas, Guru BK, Kepala Sekolah, dan Orang Tua/Wali untuk pengembalian siswa kepada orang tua apabila tidak dapat dimusyawarahkan.',
                'aktif' => true,
            ],
        ];

        foreach ($daftarSanksiPoin as $sanksiPoin) {
            AturanSanksiPoin::updateOrCreate(
                ['jenjang' => $sanksiPoin['jenjang']],
                $sanksiPoin
            );
        }
    }
}
