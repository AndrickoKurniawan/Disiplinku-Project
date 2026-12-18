<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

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

    protected static function booted(): void
    {
        static::creating(function (self $log): void {
            if (! app()->bound('request')) {
                return;
            }

            $currentRequest = request();

            if (blank($log->ip_address)) {
                $log->ip_address = $currentRequest->ip();
            }

            if (blank($log->user_agent)) {
                $log->user_agent = $currentRequest->userAgent();
            }
        });
    }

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
     * Saring agar aktivitas login dan logout tidak ikut ditampilkan.
     */
    public function scopeTanpaAutentikasi(Builder $query): Builder
    {
        return $query->whereRaw("LOWER(aksi) NOT IN ('login', 'logout')");
    }

    /**
     * Daftar aksi sensitif terkait kata sandi (hanya untuk Admin).
     *
     * @var array<int, string>
     */
    public const AKSI_PASSWORD = [
        'UBAH_PASSWORD',
        'WAJIB_GANTI_PASSWORD',
        'RESET_PASSWORD',
        'RESET_PASSWORD_EMAIL',
        'MINTA_RESET_PASSWORD',
    ];

    /**
     * Saring agar aktivitas kata sandi tidak ikut ditampilkan ke non-admin.
     */
    public function scopeTanpaAktivitasPassword(Builder $query): Builder
    {
        $placeholders = implode(', ', array_fill(0, count(self::AKSI_PASSWORD), '?'));

        return $query->whereRaw("UPPER(aksi) NOT IN ({$placeholders})", self::AKSI_PASSWORD);
    }

    /**
     * Hasilkan ringkasan perangkat (Tipe + OS + Browser/Versi) dari user_agent.
     */
    public function ringkasanPerangkat(): ?string
    {
        $userAgent = trim((string) $this->user_agent);

        if ($userAgent === '') {
            return null;
        }

        $tipe = $this->deteksiTipePerangkat($userAgent);
        $sistemOperasi = $this->deteksiSistemOperasi($userAgent);
        $browser = $this->deteksiBrowser($userAgent);

        if ($sistemOperasi === null && $browser === null) {
            return $tipe.' '.Str::limit($userAgent, 50);
        }

        return implode(' ', array_filter([$tipe, $sistemOperasi, $browser]));
    }

    private function deteksiTipePerangkat(string $userAgent): string
    {
        if (preg_match('/iPad|Tablet|PlayBook|Silk/i', $userAgent) === 1) {
            return 'Tablet';
        }

        if (stripos($userAgent, 'Android') !== false && stripos($userAgent, 'Mobile') === false) {
            return 'Tablet';
        }

        if (preg_match('/Mobile|iPhone|iPod|Android|IEMobile|Windows Phone|Opera Mini|BlackBerry|BB10/i', $userAgent) === 1) {
            return 'Mobile';
        }

        return 'PC';
    }

    private function deteksiSistemOperasi(string $userAgent): ?string
    {
        if (stripos($userAgent, 'Windows Phone') !== false) {
            return 'Windows Phone';
        }

        if (preg_match('/Windows NT|Win64|Win32|Windows/i', $userAgent) === 1) {
            return 'Windows OS';
        }

        if (stripos($userAgent, 'Android') !== false) {
            return 'Android';
        }

        if (stripos($userAgent, 'iPad') !== false) {
            return 'iPadOS';
        }

        if (preg_match('/iPhone|iPod|CPU iPhone OS/i', $userAgent) === 1) {
            return 'iOS';
        }

        if (stripos($userAgent, 'CrOS') !== false) {
            return 'ChromeOS';
        }

        if (preg_match('/Macintosh|Mac OS X/i', $userAgent) === 1) {
            return 'macOS';
        }

        if (preg_match('/Linux|X11/i', $userAgent) === 1) {
            return 'Linux';
        }

        return null;
    }

    private function deteksiBrowser(string $userAgent): ?string
    {
        $polaBrowser = [
            'Edge' => '/\b(?:Edg|EdgA|EdgiOS|Edge)\/([\d.]+)/i',
            'Opera' => '/\b(?:OPR|OPT|Opera)\/([\d.]+)/i',
            'Samsung Internet' => '/\bSamsungBrowser\/([\d.]+)/i',
            'UC Browser' => '/\bUCBrowser\/([\d.]+)/i',
            'Vivaldi' => '/\bVivaldi\/([\d.]+)/i',
            'Yandex' => '/\bYaBrowser\/([\d.]+)/i',
            'Brave' => '/\bBrave\/([\d.]+)/i',
            'Firefox' => '/\b(?:Firefox|FxiOS)\/([\d.]+)/i',
            'Chrome' => '/\b(?:Chrome|CriOS|Chromium)\/([\d.]+)/i',
        ];

        foreach ($polaBrowser as $namaBrowser => $pola) {
            if (preg_match($pola, $userAgent, $cocok) === 1) {
                return $namaBrowser.' '.$cocok[1];
            }
        }

        if (stripos($userAgent, 'Safari') !== false) {
            if (preg_match('/\bVersion\/([\d.]+)/i', $userAgent, $cocok) === 1) {
                return 'Safari '.$cocok[1];
            }

            if (preg_match('/\bSafari\/([\d.]+)/i', $userAgent, $cocok) === 1) {
                return 'Safari '.$cocok[1];
            }

            return 'Safari';
        }

        if (preg_match('/\bMSIE\s+([\d.]+)/i', $userAgent, $cocok) === 1) {
            return 'IE '.$cocok[1];
        }

        if (preg_match('/Trident\/.*?\brv:([\d.]+)/i', $userAgent, $cocok) === 1) {
            return 'IE '.$cocok[1];
        }

        if (preg_match('/\bcurl\/([\d.]+)/i', $userAgent, $cocok) === 1) {
            return 'cURL '.$cocok[1];
        }

        if (preg_match('/\bPostmanRuntime\/([\d.]+)/i', $userAgent, $cocok) === 1) {
            return 'Postman '.$cocok[1];
        }

        return null;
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