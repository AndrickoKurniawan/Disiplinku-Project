<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratPanggilan extends Model
{
    use HasFactory;

    /**
     * Label status kehadiran/pelacakan Surat Panggilan Orang Tua.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'diterbitkan' => 'Diterbitkan',
        'hadir' => 'Orang Tua Hadir',
        'tidak_hadir' => 'Tidak Hadir',
        'dijadwalkan_ulang' => 'Dijadwalkan Ulang',
        'draft' => 'Draft',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $table = 'surat_panggilan';

    protected $fillable = [
        'nomor_surat',
        'siswa_id',
        'kelas_id',
        'semester_id',
        'surat_peringatan_id',
        'kasus_id',
        'tanggal_surat',
        'tanggal_pertemuan',
        'jam_pertemuan',
        'tempat_pertemuan',
        'keperluan_umum',
        'menghadap_kepada',
        'catatan_internal',
        'status',
        'hasil_pertemuan',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'tanggal_pertemuan' => 'date',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function suratPeringatan(): BelongsTo
    {
        return $this->belongsTo(SuratPeringatan::class, 'surat_peringatan_id');
    }

    public function kasus(): BelongsTo
    {
        return $this->belongsTo(Kasus::class, 'kasus_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucwords(str_replace('_', ' ', (string) $this->status));
    }

    public function warnaBadgeStatus(): string
    {
        return match ($this->status) {
            'hadir' => 'hijau',
            'diterbitkan' => 'emas',
            'dijadwalkan_ulang' => 'kuning',
            'tidak_hadir', 'dibatalkan' => 'merah',
            default => 'slate',
        };
    }
}
