<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AturanSp extends Model
{
    use HasFactory;

    protected $table = 'aturan_sp';

    protected $fillable = [
        'tingkat_sp',
        'nama_sp',
        'batas_alfa',
        'perlu_panggilan_ortu',
        'tindakan',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tingkat_sp' => 'integer',
            'batas_alfa' => 'integer',
            'perlu_panggilan_ortu' => 'boolean',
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
        return $this->hasMany(SuratPeringatan::class, 'aturan_sp_id');
    }
}
