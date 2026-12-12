<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NomorSuratCounter extends Model
{
    use HasFactory;

    protected $table = 'nomor_surat_counter';

    protected $fillable = [
        'jenis_surat',
        'tahun',
        'kode_klasifikasi',
        'nomor_terakhir',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'nomor_terakhir' => 'integer',
        ];
    }
}
