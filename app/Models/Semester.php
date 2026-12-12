<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    use HasFactory;

    protected $table = 'semester';

    protected $fillable = [
        'tahun_ajaran',
        'semester',
        'nama_semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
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

    public function pengampu(): HasMany
    {
        return $this->hasMany(Pengampu::class, 'semester_id');
    }

    public function saldoAwalAbsensi(): HasMany
    {
        return $this->hasMany(SaldoAwalAbsensi::class, 'semester_id');
    }

    public function kasus(): HasMany
    {
        return $this->hasMany(Kasus::class, 'semester_id');
    }

    public function suratPeringatan(): HasMany
    {
        return $this->hasMany(SuratPeringatan::class, 'semester_id');
    }

    public function suratPanggilan(): HasMany
    {
        return $this->hasMany(SuratPanggilan::class, 'semester_id');
    }
}
