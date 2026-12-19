<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Akun Pengguna';

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $peran = $request->query('role');
        $status = $request->query('status');

        $daftarUser = User::query()
            ->with('roles')
            ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari): void {
                $sub->where('nama_lengkap', 'like', "%{$cari}%")
                    ->orWhere('username', 'like', "%{$cari}%");
            }))
            ->when(is_string($peran) && array_key_exists($peran, User::ROLE_LABELS), fn ($q) => $q->where(function ($sub) use ($peran): void {
                $sub->where('role', $peran)->orWhereHas('roles', fn ($r) => $r->where('role', $peran));
            }))
            ->when(in_array($status, ['1', '0'], true), fn ($q) => $q->where('aktif', $status === '1'))
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('daftarUser', 'cari', 'peran', 'status'));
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
        return view('admin.users.form', $this->dataForm($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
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

        return redirect()->route('admin.users.index')
            ->with('success', "Kata sandi akun {$user->username} berhasil direset. Pengguna wajib menggantinya saat login berikutnya.")
            ->with('kredensial_baru', ['username' => $user->username, 'password' => $passwordBaru]);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('admin.users.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $snapshot = $this->snapshot($user);

        return DB::transaction(function () use ($user, $snapshot): RedirectResponse {
            $user->roles()->delete();

            return $this->hapusAman($user, self::MODUL, "Akun {$user->username}", 'admin.users.index', $snapshot);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(User $user): array
    {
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
            ? $user->roles()->pluck('role')->reject(fn ($r) => $r === $user->role)->values()->all()
            : [];

        return [
            'user' => $user,
            'opsiGuru' => $opsiGuru,
            'emailGuru' => $emailGuru,
            'peranTambahan' => $peranTambahan,
            'labelPeran' => User::ROLE_LABELS,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?User $user = null): array
    {
        $kodePeran = array_keys(User::ROLE_LABELS);

        $aturan = [
            'guru_id' => ['nullable', 'integer', 'exists:guru,id', Rule::unique('users', 'guru_id')->ignore($user?->getKey())],
            'nama_lengkap' => ['nullable', 'required_without:guru_id', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user?->getKey())],
            'email' => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user?->getKey())],
            'role' => ['required', Rule::in($kodePeran)],
            'roles_tambahan' => ['nullable', 'array'],
            'roles_tambahan.*' => [Rule::in($kodePeran)],
        ];

        if ($user === null) {
            $aturan['password'] = ['nullable', 'string', 'min:8', 'max:100'];
        }

        $data = $request->validate($aturan, [
            'nama_lengkap.required_without' => 'Nama lengkap wajib diisi jika akun tidak ditautkan ke Data Guru.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan strip.',
            'guru_id.unique' => 'Guru tersebut sudah memiliki akun pengguna.',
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
        $peranFinal = collect($peran)->reject(fn ($r) => $r === $user->role)->unique()->values();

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
            'nama_lengkap' => $user->nama_lengkap,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'aktif' => (bool) $user->aktif,
            'roles' => $user->roles()->pluck('role')->all(),
        ];
    }
}