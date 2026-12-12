<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Pemetaan kode peran ke label Bahasa Indonesia formal.
     *
     * @var array<string, string>
     */
    public const ROLE_LABELS = [
        'admin' => 'Administrator',
        'guru_mapel' => 'Guru Mata Pelajaran',
        'wali_kelas' => 'Wali Kelas',
        'bk' => 'Guru BK',
        'kepala_sekolah' => 'Kepala Sekolah',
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
    ];

    protected $table = 'users';

    protected $fillable = [
        'guru_id',
        'nama_lengkap',
        'username',
        'email',
        'password_hash',
        'role',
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

    public function roles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'user_id');
    }

    /**
     * Daftar seluruh role unik yang dimiliki user (role utama + user_roles).
     *
     * @return array<int, string>
     */
    public function availableRoles(): array
    {
        $extraRoles = $this->relationLoaded('roles')
            ? $this->roles->pluck('role')->all()
            : $this->roles()->pluck('role')->all();

        $allRoles = array_filter(array_merge([$this->role], $extraRoles));

        return array_values(array_unique($allRoles));
    }

    /**
     * Periksa apakah user memiliki salah satu role yang diberikan.
     *
     * @param  string|array<int, string>  $roles
     */
    public function hasRole(string|array $roles): bool
    {
        $targetRoles = is_array($roles) ? $roles : [$roles];

        return count(array_intersect($targetRoles, $this->availableRoles())) > 0;
    }

    public function hasMultipleRoles(): bool
    {
        return count($this->availableRoles()) > 1;
    }

    /**
     * Ambil nama peran yang sedang aktif pada sesi pengguna saat ini.
     */
    public function activeRole(): string
    {
        $available = $this->availableRoles();
        $sessionRole = app()->bound('session') ? session('active_role') : null;

        if (is_string($sessionRole) && in_array($sessionRole, $available, true)) {
            return $sessionRole;
        }

        if (in_array($this->role, $available, true)) {
            return $this->role;
        }

        return $available[0] ?? (string) $this->role;
    }

    /**
     * Ambil label Bahasa Indonesia dari peran aktif pengguna saat ini.
     */
    public function activeRoleLabel(): string
    {
        return self::labelForRole($this->activeRole());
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
