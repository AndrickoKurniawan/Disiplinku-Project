<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Siswa extends Model
{
    use HasFactory;

    protected $table = 'siswa';

    protected $fillable = [
        'nis',
        'nisn',
        'nama_siswa',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'nama_ortu',
        'hubungan_wali',
        'no_hp_ortu',
        'pekerjaan_ortu',
        'foto_url',
        'status_siswa',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'siswa_id');
    }

    public function anggotaKelas(): HasMany
    {
        return $this->hasMany(AnggotaKelas::class, 'siswa_id');
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'anggota_kelas', 'siswa_id', 'kelas_id')
            ->withPivot(['id', 'tahun_ajaran', 'aktif'])
            ->withTimestamps();
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'siswa_id');
    }

    public function kasusSiswa(): HasMany
    {
        return $this->hasMany(KasusSiswa::class, 'siswa_id');
    }

    public function kasus(): BelongsToMany
    {
        return $this->belongsToMany(Kasus::class, 'kasus_siswa', 'siswa_id', 'kasus_id')
            ->withPivot(['id', 'kelas_id', 'peran', 'poin_dikenakan', 'catatan'])
            ->withTimestamps();
    }

    public function suratPeringatan(): HasMany
    {
        return $this->hasMany(SuratPeringatan::class, 'siswa_id');
    }

    public function suratPanggilan(): HasMany
    {
        return $this->hasMany(SuratPanggilan::class, 'siswa_id');
    }
}
