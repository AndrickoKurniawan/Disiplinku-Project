<?php

namespace Database\Seeders;

use App\Models\NomorSuratCounter;
use App\Models\PengaturanSekolah;
use Illuminate\Database\Seeder;

class PengaturanSekolahSeeder extends Seeder
{
    /**
     * Seed pengaturan sekolah SMP Negeri 2 Sungai Apit dan counter awal nomor surat.
     */
    public function run(): void
    {
        PengaturanSekolah::updateOrCreate(
            ['npsn' => '10403473'],
            [
                'nama_sekolah' => 'SMP Negeri 2 Sungai Apit',
                'nss' => '201091104002',
                'jenjang' => 'SMP',
                'alamat_sekolah' => 'Jl. Nurdin Kampung Lelang',
                'kelurahan_kampung' => 'Kampung Lelang',
                'kecamatan' => 'Sungai Apit',
                'kabupaten_kota' => 'Kabupaten Siak',
                'provinsi' => 'Riau',
                'kode_pos' => '28662',
                'telepon' => null,
                'email_sekolah' => 'smpn2sungaiapit@pendidikan.siakkab.go.id',
                'website' => null,
                'nama_instansi_induk' => 'PEMERINTAH KABUPATEN SIAK',
                'nama_dinas' => 'DINAS PENDIDIKAN DAN KEBUDAYAAN',
                'nama_kepala_sekolah' => 'H. Syafrizal, S.Pd., M.M.',
                'nip_kepala_sekolah' => '197405121999031004',
                'kota_surat' => 'Sungai Apit',
                'kode_surat' => 'SMPN2SA',
                'kode_klasifikasi_surat' => '421.3',
                'logo_sekolah_path' => null,
                'logo_kabupaten_path' => null,
                'batas_hadir_min_persen' => 75,
                'poin_maksimal_tahunan' => 125,
            ]
        );

        $tahun = (int) date('Y');

        foreach (['SP', 'PANGGILAN', 'PERJANJIAN'] as $jenisSurat) {
            NomorSuratCounter::updateOrCreate(
                [
                    'jenis_surat' => $jenisSurat,
                    'tahun' => $tahun,
                ],
                [
                    'kode_klasifikasi' => '421.3',
                    'nomor_terakhir' => 0,
                ]
            );
        }
    }
}
