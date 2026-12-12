<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuratPeringatan extends Model
{
    use HasFactory;

    /**
     * Label status pelacakan resmi Surat Peringatan.
     *
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'diterbitkan' => 'Diterbitkan',
        'diserahkan' => 'Diserahkan ke Orang Tua',
        'ditandatangani' => 'Ditandatangani',
        'disampaikan' => 'Diserahkan ke Orang Tua',
        'menunggu_kepsek' => 'Menunggu Kepala Sekolah',
        'draft' => 'Draft',
        'dibatalkan' => 'Dibatalkan',
    ];

    /**
     * Daftar status pelacakan utama yang dapat diperbarui oleh BK / Wali Kelas.
     *
     * @var array<string, string>
     */
    public const STATUS_PELACAKAN = [
        'diterbitkan' => 'Diterbitkan',
        'diserahkan' => 'Diserahkan ke Orang Tua',
        'ditandatangani' => 'Ditandatangani',
    ];

    protected $table = 'surat_peringatan';

    protected $fillable = [
        'nomor_surat',
        'jalur',
        'siswa_id',
        'kelas_id',
        'semester_id',
        'tahun_ajaran',
        'mapel_id',
        'aturan_sp_id',
        'aturan_sanksi_poin_id',
        'tingkat_sp',
        'jumlah_alfa_saat_terbit',
        'total_poin_saat_terbit',
        'tanggal_terbit',
        'alasan_ringkas',
        'catatan_internal',
        'perlu_materai',
        'skorsing_mulai',
        'skorsing_selesai',
        'status',
        'dibuat_oleh',
        'disetujui_oleh',
        'disetujui_pada',
        'catatan_kepsek',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tingkat_sp' => 'integer',
            'jumlah_alfa_saat_terbit' => 'integer',
            'total_poin_saat_terbit' => 'integer',
            'tanggal_terbit' => 'date',
            'perlu_materai' => 'boolean',
            'skorsing_mulai' => 'date',
            'skorsing_selesai' => 'date',
            'disetujui_pada' => 'datetime',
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

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class, 'mapel_id');
    }

    public function aturanSp(): BelongsTo
    {
        return $this->belongsTo(AturanSp::class, 'aturan_sp_id');
    }

    public function aturanSanksiPoin(): BelongsTo
    {
        return $this->belongsTo(AturanSanksiPoin::class, 'aturan_sanksi_poin_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function suratPanggilan(): HasMany
    {
        return $this->hasMany(SuratPanggilan::class, 'surat_peringatan_id');
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucwords(str_replace('_', ' ', (string) $this->status));
    }

    public function warnaBadgeStatus(): string
    {
        return match ($this->status) {
            'ditandatangani' => 'hijau',
            'diserahkan', 'disampaikan' => 'emas',
            'diterbitkan' => 'oranye',
            'menunggu_kepsek' => 'kuning',
            'dibatalkan' => 'merah',
            default => 'slate',
        };
    }

    public function judulDokumen(): string
    {
        if ($this->tingkat_sp !== null && $this->tingkat_sp > 0) {
            return 'SURAT PERINGATAN '.$this->tingkat_sp.' (SP '.$this->tingkat_sp.')';
        }

        if ($this->aturanSanksiPoin !== null) {
            return strtoupper($this->aturanSanksiPoin->nama_sanksi);
        }

        return 'SURAT PERINGATAN TERTULIS';
    }
}
