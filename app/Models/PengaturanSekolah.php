<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengaturanSekolah extends Model
{
    use HasFactory;

    protected $table = 'pengaturan_sekolah';

    protected $fillable = [
        'nama_sekolah',
        'npsn',
        'nss',
        'nis',
        'jenjang',
        'alamat_sekolah',
        'kelurahan_kampung',
        'kecamatan',
        'kabupaten_kota',
        'provinsi',
        'kode_pos',
        'telepon',
        'faksimile',
        'email_sekolah',
        'website',
        'nama_instansi_induk',
        'nama_dinas',
        'nama_kepala_sekolah',
        'nip_kepala_sekolah',
        'kota_surat',
        'kode_surat',
        'kode_klasifikasi_surat',
        'logo_sekolah_path',
        'logo_kabupaten_path',
        'batas_hadir_min_persen',
        'poin_maksimal_tahunan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'batas_hadir_min_persen' => 'integer',
            'poin_maksimal_tahunan' => 'integer',
        ];
    }
}
