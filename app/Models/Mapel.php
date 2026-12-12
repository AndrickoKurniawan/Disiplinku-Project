<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mapel extends Model
{
    use HasFactory;

    protected $table = 'mapel';

    protected $fillable = [
        'kode_mapel',
        'nama_mapel',
        'kelompok',
        'kkm',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kkm' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function pengampu(): HasMany
    {
        return $this->hasMany(Pengampu::class, 'mapel_id');
    }

    public function saldoAwalAbsensi(): HasMany
    {
        return $this->hasMany(SaldoAwalAbsensi::class, 'mapel_id');
    }

    public function suratPeringatan(): HasMany
    {
        return $this->hasMany(SuratPeringatan::class, 'mapel_id');
    }
}
