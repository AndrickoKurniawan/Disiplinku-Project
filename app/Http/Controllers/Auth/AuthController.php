<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login tertutup Disiplinku.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Proses autentikasi pengguna menggunakan username dan kolom password_hash.
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $username = trim((string) $request->validated('username'));
        $password = (string) $request->validated('password');

        $user = User::query()
            ->with('roles')
            ->where('username', $username)
            ->first();

        if ($user === null || ! Hash::check($password, (string) $user->password_hash)) {
            RateLimiter::hit($request->throttleKey());

            throw ValidationException::withMessages([
                'username' => 'Nama pengguna atau kata sandi yang Anda masukkan tidak sesuai.',
            ]);
        }

        if (! $user->aktif) {
            RateLimiter::hit($request->throttleKey());

            LogAktivitas::catat(
                aksi: 'LOGIN_DITOLAK_NONAKTIF',
                modul: 'Autentikasi',
                deskripsi: "Percobaan masuk ditolak karena akun {$user->username} berstatus nonaktif.",
                tabelReferensi: 'users',
                referensiId: $user->id,
                userId: $user->id,
                request: $request,
            );

            throw ValidationException::withMessages([
                'username' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Administrator Sekolah.',
            ]);
        }

        RateLimiter::clear($request->throttleKey());

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $availableRoles = $user->availableRoles();

        $user->forceFill([
            'terakhir_login' => now(),
        ])->save();

        LogAktivitas::catat(
            aksi: 'LOGIN',
            modul: 'Autentikasi',
            deskripsi: "Pengguna {$user->nama_lengkap} ({$user->username}) berhasil masuk dengan peran ".$user->rolesSummaryLabel(', ').'.',
            tabelReferensi: 'users',
            referensiId: $user->id,
            dataBaru: ['roles' => $availableRoles],
            userId: $user->id,
            request: $request,
        );

        if ($user->wajib_ganti_password) {
            return redirect()
                ->route('password.force.edit')
                ->with('warning', 'Demi keamanan akun, Anda wajib memperbarui kata sandi bawaan terlebih dahulu.');
        }

        if ($user->isSiswa()) {
            $intended = $request->session()->pull('url.intended');
            if (is_string($intended)) {
                $intendedPath = (string) (parse_url($intended, PHP_URL_PATH) ?? '');
                if (str_starts_with($intendedPath, '/siswa')) {
                    return redirect()->to($intended);
                }
            }

            return redirect()->route('siswa.dashboard');
        }

        return redirect()->intended(route($user->dashboardRoute()));
    }

    /**
     * Akhiri sesi pengguna dan catat aktivitas keluar.
     */
    public function logout(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null) {
            LogAktivitas::catat(
                aksi: 'LOGOUT',
                modul: 'Autentikasi',
                deskripsi: "Pengguna {$user->nama_lengkap} ({$user->username}) keluar dari sistem.",
                tabelReferensi: 'users',
                referensiId: $user->id,
                userId: $user->id,
                request: $request,
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Anda telah berhasil keluar dari sistem.');
    }
}
