<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AturanSanksiPoin extends Model
{
    use HasFactory;

    protected $table = 'aturan_sanksi_poin';

    protected $fillable = [
        'jenjang',
        'nama_sanksi',
        'batas_poin',
        'tingkat_sp',
        'penanggung_jawab',
        'perlu_panggilan_ortu',
        'perlu_perjanjian',
        'perlu_materai',
        'durasi_skorsing_hari',
        'perlu_persetujuan_kepsek',
        'tindakan',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenjang' => 'integer',
            'batas_poin' => 'integer',
            'tingkat_sp' => 'integer',
            'perlu_panggilan_ortu' => 'boolean',
            'perlu_perjanjian' => 'boolean',
            'perlu_materai' => 'boolean',
            'durasi_skorsing_hari' => 'integer',
            'perlu_persetujuan_kepsek' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function suratPeringatan(): HasMany
    {
        return $this->hasMany(SuratPeringatan::class, 'aturan_sanksi_poin_id');
    }
}
