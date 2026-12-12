<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranKasus extends Model
{
    use HasFactory;

    protected $table = 'lampiran_kasus';

    protected $fillable = [
        'kasus_id',
        'nama_file',
        'file_path',
        'mime_type',
        'ukuran_byte',
        'jenis_lampiran',
        'keterangan',
        'diunggah_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ukuran_byte' => 'integer',
        ];
    }

    public function kasus(): BelongsTo
    {
        return $this->belongsTo(Kasus::class, 'kasus_id');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }
}
