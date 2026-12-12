<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogAktivitas extends Model
{
    use HasFactory;

    protected $table = 'log_aktivitas';

    protected $fillable = [
        'user_id',
        'aksi',
        'modul',
        'tabel_referensi',
        'referensi_id',
        'deskripsi',
        'data_lama',
        'data_baru',
        'ip_address',
        'user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'referensi_id' => 'integer',
            'data_lama' => 'array',
            'data_baru' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Catat aktivitas pengguna ke tabel log_aktivitas secara terpusat.
     *
     * @param  array<string, mixed>|null  $dataLama
     * @param  array<string, mixed>|null  $dataBaru
     */
    public static function catat(
        string $aksi,
        ?string $modul = null,
        ?string $deskripsi = null,
        ?string $tabelReferensi = null,
        ?int $referensiId = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?int $userId = null,
        ?Request $request = null,
    ): self {
        $activeRequest = $request ?? (app()->bound('request') ? request() : null);

        return self::query()->create([
            'user_id' => $userId ?? Auth::id(),
            'aksi' => $aksi,
            'modul' => $modul,
            'tabel_referensi' => $tabelReferensi,
            'referensi_id' => $referensiId,
            'deskripsi' => $deskripsi,
            'data_lama' => $dataLama,
            'data_baru' => $dataBaru,
            'ip_address' => $activeRequest?->ip(),
            'user_agent' => $activeRequest?->userAgent(),
        ]);
    }
}
