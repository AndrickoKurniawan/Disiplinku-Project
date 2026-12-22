<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Akun Pengguna';

    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'siswa' ? 'siswa' : 'staf';
        $cari = trim((string) $request->query('q', ''));
        $peran = $request->query('role');
        $status = $request->query('status');
        $kelasId = $request->integer('kelas_id');
        $tahunAjaran = $this->semesterAktif()?->tahun_ajaran;

        $totalAkunStaf = User::query()->where('role', '<>', 'siswa')->count();
        $totalAkunSiswa = User::query()->where('role', 'siswa')->count();
        $totalSiswaAktif = Siswa::query()->where('status_siswa', 'aktif')->count();
        $siswaSudahAktivasi = Siswa::query()
            ->where('status_siswa', 'aktif')
            ->whereHas('user', fn ($q) => $q->where('role', 'siswa'))
            ->count();
        $siswaBelumAktivasi = max(0, $totalSiswaAktif - $siswaSudahAktivasi);
        $akunSiswaNonaktif = User::query()->where('role', 'siswa')->where('aktif', false)->count();

        if ($tab === 'siswa') {
            $daftarUser = User::query()
                ->with([
                    'siswa.anggotaKelas' => fn ($q) => $q
                        ->where('aktif', true)
                        ->when($tahunAjaran !== null, fn ($s) => $s->where('tahun_ajaran', $tahunAjaran))
                        ->with('kelas:id,nama_kelas,tahun_ajaran'),
                ])
                ->where('role', 'siswa')
                ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari): void {
                    $sub->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('username', 'like', "%{$cari}%")
                        ->orWhere('email', 'like', "%{$cari}%")
                        ->orWhereHas('siswa', function ($sq) use ($cari): void {
                            $sq->where('nama_siswa', 'like', "%{$cari}%")
                                ->orWhere('nis', 'like', "%{$cari}%")
                                ->orWhere('nisn', 'like', "%{$cari}%");
                        });
                }))
                ->when($kelasId > 0, fn ($q) => $q->whereHas('siswa.anggotaKelas', function ($ak) use ($kelasId): void {
                    $ak->where('kelas_id', $kelasId)->where('aktif', true);
                }))
                ->when(in_array($status, ['1', '0'], true), fn ($q) => $q->where('aktif', $status === '1'))
                ->orderBy('nama_lengkap')
                ->paginate(15)
                ->withQueryString();

            $opsiKelas = Kelas::query()
                ->when($tahunAjaran !== null, fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
                ->orderByDesc('tahun_ajaran')
                ->orderBy('tingkat')
                ->orderBy('nama_kelas')
                ->get()
                ->mapWithKeys(fn (Kelas $k) => [$k->id => "{$k->nama_kelas} ({$k->tahun_ajaran})"])
                ->all();
        } else {
            $daftarUser = User::query()
                ->with('roles')
                ->where('role', '<>', 'siswa')
                ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari): void {
                    $sub->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('username', 'like', "%{$cari}%")
                        ->orWhere('email', 'like', "%{$cari}%");
                }))
                ->when(is_string($peran) && array_key_exists($peran, User::STAFF_ROLE_LABELS), fn ($q) => $q->where(function ($sub) use ($peran): void {
                    $sub->where('role', $peran)->orWhereHas('roles', fn ($r) => $r->where('role', $peran));
                }))
                ->when(in_array($status, ['1', '0'], true), fn ($q) => $q->where('aktif', $status === '1'))
                ->orderBy('nama_lengkap')
                ->paginate(15)
                ->withQueryString();

            $opsiKelas = [];
        }

        return view('admin.users.index', [
            'tab' => $tab,
            'daftarUser' => $daftarUser,
            'cari' => $cari,
            'peran' => $peran,
            'status' => $status,
            'kelasId' => $kelasId,
            'opsiKelas' => $opsiKelas,
            'totalAkunStaf' => $totalAkunStaf,
            'totalAkunSiswa' => $totalAkunSiswa,
            'totalSiswaAktif' => $totalSiswaAktif,
            'siswaSudahAktivasi' => $siswaSudahAktivasi,
            'siswaBelumAktivasi' => $siswaBelumAktivasi,
            'akunSiswaNonaktif' => $akunSiswaNonaktif,
            'labelPeranStaf' => User::STAFF_ROLE_LABELS,
        ]);
    }

    public function create(Request $request): View
    {
        $user = new User(['aktif' => true, 'role' => 'guru_mapel']);
        $guru = Guru::query()->find($request->query('guru_id'));

        if ($guru !== null) {
            $user->guru_id = $guru->id;
            $user->nama_lengkap = $guru->nama_lengkap;
            $user->email = $guru->email;
            $user->username = Str::of($guru->nip ?: Str::slug($guru->nama_lengkap, '.'))->limit(40, '')->toString();
        }

        return view('admin.users.form', $this->dataForm($user));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        $passwordManual = filled($data['password'] ?? null);
        $passwordPlain = $passwordManual ? $data['password'] : Str::password(10, symbols: false);

        $user = DB::transaction(function () use ($data, $passwordPlain): User {
            $user = User::query()->create([
                'guru_id' => $data['guru_id'] ?? null,
                'siswa_id' => null,
                'nama_lengkap' => $data['nama_lengkap'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'password_hash' => $passwordPlain,
                'role' => $data['role'],
                'aktif' => $data['aktif'],
                'wajib_ganti_password' => true,
            ]);

            if ($user->guru_id !== null && filled($user->email)) {
                $guru = Guru::query()->find($user->guru_id);
                if ($guru !== null && $guru->email !== $user->email) {
                    $guru->update(['email' => $user->email]);
                }
            }

            $this->sinkronPeranTambahan($user, $data['roles_tambahan'] ?? []);

            return $user;
        });

        $this->catat('TAMBAH', self::MODUL, "Membuat akun pengguna {$user->username}.", $user, null, $this->snapshot($user));

        $respons = redirect()->route('admin.users.index')->with('success', "Akun {$user->username} berhasil dibuat. Pengguna wajib mengganti kata sandi saat login pertama.");

        return $passwordManual
            ? $respons
            : $respons->with('kredensial_baru', ['username' => $user->username, 'password' => $passwordPlain]);
    }

    public function edit(User $user): View
    {
        if ($user->isSiswa()) {
            $user->load('siswa');
        }

        return view('admin.users.form', $this->dataForm($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->isSiswa()) {
            return $this->updateAkunSiswa($request, $user);
        }

        $data = $this->validasi($request, $user);
        $lama = $this->snapshot($user);

        if ($user->is($request->user())) {
            if (! $data['aktif']) {
                return back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
            if ($data['role'] !== 'admin') {
                return back()->withInput()->with('error', 'Peran utama akun Anda sendiri harus tetap Administrator.');
            }
        }

        DB::transaction(function () use ($user, $data): void {
            $user->update([
                'guru_id' => $data['guru_id'] ?? null,
                'siswa_id' => null,
                'nama_lengkap' => $data['nama_lengkap'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'role' => $data['role'],
                'aktif' => $data['aktif'],
            ]);

            if ($user->guru_id !== null && ($user->wasChanged('email') || ($user->wasChanged('guru_id') && filled($user->email)))) {
                $guru = Guru::query()->find($user->guru_id);
                if ($guru !== null && $guru->email !== $user->email) {
                    $guru->update(['email' => $user->email]);
                }
            }

            $this->sinkronPeranTambahan($user, $data['roles_tambahan'] ?? []);
        });

        $this->catat('UBAH', self::MODUL, "Mengubah akun pengguna {$user->username}.", $user, $lama, $this->snapshot($user->fresh()));

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $passwordBaru = Str::password(10, symbols: false);
        $isSiswa = $user->isSiswa();

        $user->update([
            'password_hash' => $passwordBaru,
            'wajib_ganti_password' => true,
            'password_diubah_pada' => null,
        ]);

        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->when(
                $user->is($request->user()),
                fn ($q) => $q->where('id', '!=', $request->session()->getId()),
            )->delete();
        }

        if (filled($user->email)) {
            DB::table('password_reset_tokens')
                ->whereRaw('LOWER(email) = ?', [strtolower(trim($user->email))])
                ->delete();
        }

        $this->catat('RESET_PASSWORD', self::MODUL, "Mereset kata sandi akun {$user->username}.", $user);

        $redirectUrl = $isSiswa
            ? route('admin.users.index', ['tab' => 'siswa'])
            : route('admin.users.index');

        return redirect()->to($redirectUrl)
            ->with('success', "Kata sandi akun {$user->username} berhasil direset. Pengguna wajib menggantinya saat login berikutnya.")
            ->with('kredensial_baru', ['username' => $user->username, 'password' => $passwordBaru]);
    }

    public function toggleAktif(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('admin.users.index')->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $isSiswa = $user->isSiswa();
        $lama = $this->snapshot($user);
        $statusBaru = ! $user->aktif;

        $user->update([
            'aktif' => $statusBaru,
        ]);

        if (! $statusBaru && config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $labelAkun = $isSiswa ? "akun siswa {$user->username}" : "akun pengguna {$user->username}";
        $aksiTeks = $statusBaru ? 'Mengaktifkan' : 'Menonaktifkan';

        $this->catat('TOGGLE_AKTIF', self::MODUL, "{$aksiTeks} {$labelAkun}.", $user, $lama, $this->snapshot($user->fresh()));

        $redirectUrl = $isSiswa
            ? route('admin.users.index', ['tab' => 'siswa'])
            : route('admin.users.index');

        $statusLabel = $statusBaru ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->to($redirectUrl)->with('success', ucfirst($labelAkun)." berhasil {$statusLabel}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('admin.users.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $isSiswa = $user->isSiswa();
        $snapshot = $this->snapshot($user);
        $label = $isSiswa ? "Akun siswa {$user->username}" : "Akun {$user->username}";
        $redirectUrl = $isSiswa
            ? route('admin.users.index', ['tab' => 'siswa'])
            : route('admin.users.index');

        try {
            DB::transaction(function () use ($user): void {
                $user->roles()->delete();
                $user->delete();
            });
        } catch (QueryException) {
            return redirect()->to($redirectUrl)->with(
                'error',
                "{$label} tidak dapat dihapus karena masih digunakan oleh data lain. Nonaktifkan akun tersebut sebagai alternatif."
            );
        }

        $user->hapusFileAvatar();

        $this->catat('HAPUS', self::MODUL, "Menghapus {$label}.", $user, $snapshot, null);

        return redirect()->to($redirectUrl)->with('success', "{$label} berhasil dihapus.");
    }

    /**
     * Perbarui email & status aktif khusus Akun Siswa (terisolasi dari peran staf).
     */
    private function updateAkunSiswa(Request $request, User $user): RedirectResponse
    {
        if ($request->filled('role') && $request->input('role') !== 'siswa') {
            throw ValidationException::withMessages([
                'role' => 'Akun siswa tidak dapat diubah menjadi peran staf.',
            ]);
        }

        if (! empty($request->input('roles_tambahan'))) {
            throw ValidationException::withMessages([
                'roles_tambahan' => 'Akun siswa tidak dapat digabung dengan peran staf.',
            ]);
        }

        if ($request->filled('guru_id')) {
            throw ValidationException::withMessages([
                'guru_id' => 'Akun siswa tidak dapat ditautkan ke Data Guru.',
            ]);
        }

        $validated = $request->validate([
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->getKey())],
        ], [
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 120 karakter.',
            'email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
        ]);

        $user->loadMissing('siswa');
        $lama = $this->snapshot($user);
        $email = isset($validated['email']) && trim((string) $validated['email']) !== ''
            ? trim((string) $validated['email'])
            : null;
        $aktif = $request->boolean('aktif');

        DB::transaction(function () use ($user, $email, $aktif): void {
            $user->update([
                'guru_id' => null,
                'nama_lengkap' => $user->siswa?->nama_siswa ?? $user->nama_lengkap,
                'username' => $user->siswa?->nis ?? $user->username,
                'email' => $email,
                'role' => 'siswa',
                'aktif' => $aktif,
            ]);

            $user->roles()->where('role', '<>', 'siswa')->delete();
            if (! $user->roles()->where('role', 'siswa')->exists()) {
                UserRole::query()->create(['user_id' => $user->id, 'role' => 'siswa']);
            }
        });

        $this->catat('UBAH', self::MODUL, "Mengubah akun siswa {$user->username}.", $user, $lama, $this->snapshot($user->fresh()));

        return redirect()
            ->route('admin.users.index', ['tab' => 'siswa'])
            ->with('success', "Akun siswa {$user->username} berhasil diperbarui.");
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(User $user): array
    {
        if ($user->exists && $user->isSiswa()) {
            return [
                'user' => $user,
                'isAkunSiswa' => true,
                'opsiGuru' => [],
                'emailGuru' => [],
                'peranTambahan' => [],
                'labelPeran' => User::STAFF_ROLE_LABELS,
            ];
        }

        $guruTerpakai = User::query()
            ->whereNotNull('guru_id')
            ->when($user->exists, fn ($q) => $q->whereKeyNot($user->getKey()))
            ->pluck('guru_id');

        $daftarGuru = Guru::query()
            ->whereNotIn('id', $guruTerpakai)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'email']);

        $opsiGuru = $daftarGuru->pluck('nama_lengkap', 'id')->all();
        $emailGuru = $daftarGuru->whereNotNull('email')->pluck('email', 'id')->all();

        $peranTambahan = $user->exists
            ? $user->roles()->pluck('role')->reject(fn ($r) => $r === $user->role || $r === 'siswa')->values()->all()
            : [];

        return [
            'user' => $user,
            'isAkunSiswa' => false,
            'opsiGuru' => $opsiGuru,
            'emailGuru' => $emailGuru,
            'peranTambahan' => $peranTambahan,
            'labelPeran' => User::STAFF_ROLE_LABELS,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?User $user = null): array
    {
        $kodePeranStaf = array_keys(User::STAFF_ROLE_LABELS);

        $aturan = [
            'guru_id' => ['nullable', 'integer', 'exists:guru,id', Rule::unique('users', 'guru_id')->ignore($user?->getKey())],
            'nama_lengkap' => ['nullable', 'required_without:guru_id', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user?->getKey())],
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user?->getKey())],
            'role' => ['required', Rule::in($kodePeranStaf)],
            'roles_tambahan' => ['nullable', 'array'],
            'roles_tambahan.*' => [Rule::in($kodePeranStaf)],
        ];

        if ($user === null) {
            $aturan['password'] = ['nullable', 'string', 'min:8', 'max:100'];
        }

        $data = $request->validate($aturan, [
            'nama_lengkap.required_without' => 'Nama lengkap wajib diisi jika akun tidak ditautkan ke Data Guru.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan strip.',
            'guru_id.unique' => 'Guru tersebut sudah memiliki akun pengguna.',
            'role.in' => 'Peran akun staf tidak valid atau tidak dapat digabung dengan peran siswa.',
            'roles_tambahan.*.in' => 'Peran tambahan hanya berlaku untuk peran staf/pendidik.',
        ]);

        if (! empty($data['guru_id'])) {
            $data['nama_lengkap'] = Guru::query()->findOrFail($data['guru_id'])->nama_lengkap;
        }

        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }

    /**
     * @param  array<int, string>  $peran
     */
    private function sinkronPeranTambahan(User $user, array $peran): void
    {
        $peranFinal = collect($peran)
            ->reject(fn ($r) => $r === $user->role || $r === 'siswa')
            ->unique()
            ->values();

        $user->roles()->whereNotIn('role', $peranFinal->all())->delete();

        $sudahAda = $user->roles()->pluck('role');

        foreach ($peranFinal->diff($sudahAda) as $kode) {
            UserRole::query()->create(['user_id' => $user->id, 'role' => $kode]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $user): array
    {
        return [
            'guru_id' => $user->guru_id,
            'siswa_id' => $user->siswa_id,
            'nama_lengkap' => $user->nama_lengkap,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'aktif' => (bool) $user->aktif,
            'roles' => $user->roles()->pluck('role')->all(),
        ];
    }
}
