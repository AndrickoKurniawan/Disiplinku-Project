<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kasus extends Model
{
    use HasFactory;

    protected $table = 'kasus';

    protected $fillable = [
        'kode_kasus',
        'semester_id',
        'jenis_pelanggaran_id',
        'pengampu_id',
        'tanggal_kejadian',
        'waktu_kejadian',
        'lokasi_kejadian',
        'detail_lokasi',
        'kronologi',
        'hukuman_langsung_diberikan',
        'dilaporkan_oleh',
        'ditangani_oleh',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_kejadian' => 'date',
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function jenisPelanggaran(): BelongsTo
    {
        return $this->belongsTo(JenisPelanggaran::class, 'jenis_pelanggaran_id');
    }

    public function pengampu(): BelongsTo
    {
        return $this->belongsTo(Pengampu::class, 'pengampu_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dilaporkan_oleh');
    }

    public function penangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    public function kasusSiswa(): HasMany
    {
        return $this->hasMany(KasusSiswa::class, 'kasus_id');
    }

    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'kasus_siswa', 'kasus_id', 'siswa_id')
            ->withPivot(['id', 'kelas_id', 'peran', 'poin_dikenakan', 'catatan'])
            ->withTimestamps();
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjut::class, 'kasus_id');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(LampiranKasus::class, 'kasus_id');
    }

    public function suratPanggilan(): HasMany
    {
        return $this->hasMany(SuratPanggilan::class, 'kasus_id');
    }
}
