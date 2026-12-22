<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\File;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Pemetaan kode peran staf/pendidik ke label Bahasa Indonesia formal.
     *
     * @var array<string, string>
     */
    public const STAFF_ROLE_LABELS = [
        'admin' => 'Administrator',
        'guru_mapel' => 'Guru Mata Pelajaran',
        'wali_kelas' => 'Wali Kelas',
        'bk' => 'Guru BK',
        'kepala_sekolah' => 'Kepala Sekolah',
    ];

    /**
     * Pemetaan seluruh kode peran (termasuk siswa) ke label Bahasa Indonesia formal.
     *
     * @var array<string, string>
     */
    public const ROLE_LABELS = [
        'admin' => 'Administrator',
        'guru_mapel' => 'Guru Mata Pelajaran',
        'wali_kelas' => 'Wali Kelas',
        'bk' => 'Guru BK',
        'kepala_sekolah' => 'Kepala Sekolah',
        'siswa' => 'Siswa',
    ];

    /**
     * Urutan prioritas peran dari cakupan tertinggi ke spesifik.
     *
     * @var array<int, string>
     */
    public const ROLE_PRIORITY = [
        'admin',
        'kepala_sekolah',
        'bk',
        'wali_kelas',
        'guru_mapel',
        'siswa',
    ];

    /**
     * Pemetaan kode peran ke nama rute dashboard masing-masing peran.
     *
     * @var array<string, string>
     */
    public const ROLE_DASHBOARD_ROUTES = [
        'admin' => 'admin.dashboard',
        'guru_mapel' => 'guru-mapel.dashboard',
        'wali_kelas' => 'wali-kelas.dashboard',
        'bk' => 'bk.dashboard',
        'kepala_sekolah' => 'kepala-sekolah.dashboard',
        'siswa' => 'siswa.dashboard',
    ];

    protected $table = 'users';

    protected $fillable = [
        'guru_id',
        'siswa_id',
        'nama_lengkap',
        'username',
        'email',
        'password_hash',
        'role',
        'avatar',
        'avatar_url',
        'wajib_ganti_password',
        'password_diubah_pada',
        'aktif',
        'terakhir_login',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'wajib_ganti_password' => 'boolean',
            'password_diubah_pada' => 'datetime',
            'aktif' => 'boolean',
            'terakhir_login' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if ($user->role === 'siswa') {
                $user->guru_id = null;
            } else {
                $user->siswa_id = null;
            }
        });
    }

    /**
     * Kolom kredensial password pada tabel users.
     */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'user_id');
    }

    /**
     * Periksa apakah akun merupakan akun portal siswa.
     */
    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    /**
     * Daftar seluruh kode peran unik yang dimiliki user (role utama + user_roles).
     * Peran 'siswa' terisolasi penuh dan tidak dapat digabung dengan peran staf.
     *
     * @return array<int, string>
     */
    public function availableRoles(): array
    {
        if ($this->isSiswa()) {
            return ['siswa'];
        }

        $extraRoles = $this->relationLoaded('roles')
            ? $this->roles->pluck('role')->all()
            : $this->roles()->pluck('role')->all();

        $allRoles = array_filter(
            array_merge([$this->role], $extraRoles),
            fn (?string $role): bool => $role !== null && $role !== '' && $role !== 'siswa'
        );

        return array_values(array_unique($allRoles));
    }

    /**
     * Periksa apakah user memiliki satu peran tertentu.
     */
    public function hasRole(string $role): bool
    {
        return in_array($role, $this->availableRoles(), true);
    }

    /**
     * Periksa apakah user memiliki minimal satu dari daftar peran yang diberikan.
     *
     * @param  array<int, string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return count(array_intersect($roles, $this->availableRoles())) > 0;
    }

    /**
     * Tentukan peran prioritas tertinggi yang dimiliki user untuk rute/label default.
     */
    public function primaryRole(): string
    {
        $available = $this->availableRoles();

        foreach (self::ROLE_PRIORITY as $priorityRole) {
            if (in_array($priorityRole, $available, true)) {
                return $priorityRole;
            }
        }

        return $available[0] ?? ((string) $this->role !== '' ? (string) $this->role : 'guru_mapel');
    }

    /**
     * Daftar seluruh label Bahasa Indonesia untuk peran yang dimiliki user.
     *
     * @return array<int, string>
     */
    public function roleLabels(): array
    {
        return array_map(
            fn (string $role): string => self::labelForRole($role),
            $this->availableRoles()
        );
    }

    /**
     * Ringkasan gabungan seluruh label peran milik user (misal: "Guru Mata Pelajaran & Wali Kelas").
     */
    public function rolesSummaryLabel(string $separator = ' & '): string
    {
        $labels = $this->roleLabels();

        if ($labels === []) {
            return 'Pengguna';
        }

        return implode($separator, $labels);
    }

    /**
     * Nama rute dashboard default berdasarkan peran prioritas tertinggi user.
     */
    public function dashboardRoute(): string
    {
        return self::dashboardRouteForRole($this->primaryRole());
    }

    /**
     * Konversi kode role menjadi label formal Bahasa Indonesia.
     */
    public static function labelForRole(?string $role): string
    {
        if ($role === null || $role === '') {
            return 'Pengguna';
        }

        return self::ROLE_LABELS[$role] ?? ucwords(str_replace('_', ' ', $role));
    }

    /**
     * Ambil nama rute dashboard utama sesuai kode role.
     */
    public static function dashboardRouteForRole(?string $role): string
    {
        if ($role !== null && isset(self::ROLE_DASHBOARD_ROUTES[$role])) {
            return self::ROLE_DASHBOARD_ROUTES[$role];
        }

        return 'guru-mapel.dashboard';
    }

    /**
     * Bentuk inisial maksimal 2 huruf untuk avatar profil polos.
     */
    public function initials(): string
    {
        $cleanName = preg_replace('/\b(H|Hj|Drs|Dra|Dr|Ir)\.\s*/iu', '', (string) $this->nama_lengkap) ?? (string) $this->nama_lengkap;
        $baseName = explode(',', trim($cleanName))[0];
        $words = preg_split('/\s+/u', trim($baseName)) ?: [];
        $letters = '';

        foreach ($words as $word) {
            if ($word !== '') {
                $letters .= mb_strtoupper(mb_substr($word, 0, 1));
            }
            if (mb_strlen($letters) >= 2) {
                break;
            }
        }

        return $letters !== '' ? $letters : 'DS';
    }

    /**
     * Path fisik file foto profil di dalam folder public/uploads/avatars.
     */
    public function avatarPublicPath(): ?string
    {
        $namaFile = basename(trim((string) $this->avatar));

        if ($namaFile === '' || $namaFile === '.' || $namaFile === '..') {
            return null;
        }

        return public_path('uploads/avatars/'.$namaFile);
    }

    /**
     * Periksa apakah user memiliki file foto profil yang tersimpan di server.
     */
    public function hasAvatar(): bool
    {
        $path = $this->avatarPublicPath();

        return $path !== null && File::isFile($path);
    }

    /**
     * Hapus file fisik foto profil dari folder public/uploads/avatars jika ada.
     */
    public function hapusFileAvatar(): void
    {
        $path = $this->avatarPublicPath();

        if ($path !== null && File::isFile($path)) {
            File::delete($path);
        }
    }

    /**
     * URL foto profil pengguna atau fallback SVG avatar inisial nama.
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->hasAvatar()) {
            $namaFile = basename(trim((string) $this->avatar));

            return asset('uploads/avatars/'.$namaFile);
        }

        $inisial = htmlspecialchars($this->initials(), ENT_QUOTES, 'UTF-8');
        $svg = <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="128" height="128" role="img" aria-label="{$inisial}">
            <defs>
                <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#29569B"/>
                    <stop offset="100%" stop-color="#0B254D"/>
                </linearGradient>
            </defs>
            <rect width="128" height="128" fill="url(#bg)"/>
            <text x="50%" y="52%" dominant-baseline="central" text-anchor="middle" fill="#FFDEA8" font-family="Plus Jakarta Sans, Segoe UI, Arial, sans-serif" font-size="48" font-weight="800" letter-spacing="1">{$inisial}</text>
        </svg>
        SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function pertemuanDiinput(): HasMany
    {
        return $this->hasMany(Pertemuan::class, 'diinput_oleh');
    }

    public function absensiDiverifikasi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'diverifikasi_oleh');
    }

    public function kasusDilaporkan(): HasMany
    {
        return $this->hasMany(Kasus::class, 'dilaporkan_oleh');
    }

    public function kasusDitangani(): HasMany
    {
        return $this->hasMany(Kasus::class, 'ditangani_oleh');
    }

    public function tindakLanjutDitangani(): HasMany
    {
        return $this->hasMany(TindakLanjut::class, 'ditangani_oleh');
    }

    public function lampiranDiunggah(): HasMany
    {
        return $this->hasMany(LampiranKasus::class, 'diunggah_oleh');
    }

    public function suratPeringatanDibuat(): HasMany
    {
        return $this->hasMany(SuratPeringatan::class, 'dibuat_oleh');
    }

    public function suratPeringatanDisetujui(): HasMany
    {
        return $this->hasMany(SuratPeringatan::class, 'disetujui_oleh');
    }

    public function suratPanggilanDibuat(): HasMany
    {
        return $this->hasMany(SuratPanggilan::class, 'dibuat_oleh');
    }

    public function logAktivitas(): HasMany
    {
        return $this->hasMany(LogAktivitas::class, 'user_id');
    }
}
