<?php

namespace App\Http\Middleware;

use App\Models\LogAktivitas;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    /**
     * Pastikan akun aktif dan paksa pengguna mengganti password bawaan bila wajib_ganti_password bernilai true.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (! $user->aktif) {
            LogAktivitas::catat(
                aksi: 'SESI_DIHENTIKAN_NONAKTIF',
                modul: 'Autentikasi',
                deskripsi: "Sesi pengguna {$user->username} dihentikan otomatis karena akun berstatus nonaktif.",
                tabelReferensi: 'users',
                referensiId: $user->id,
                userId: $user->id,
                request: $request,
            );

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'username' => 'Sesi Anda telah diakhiri karena akun dinonaktifkan oleh Administrator.',
                ]);
        }

        $availableRoles = $user->availableRoles();
        $activeRole = $request->session()->get('active_role');

        if (! is_string($activeRole) || ! in_array($activeRole, $availableRoles, true)) {
            $activeRole = in_array($user->role, $availableRoles, true)
                ? $user->role
                : ($availableRoles[0] ?? (string) $user->role);

            $request->session()->put('active_role', $activeRole);
        }

        if ($user->wajib_ganti_password && ! $request->routeIs('password.force.*', 'logout')) {
            return redirect()
                ->route('password.force.edit')
                ->with('warning', 'Silakan ganti kata sandi bawaan Anda terlebih dahulu sebelum melanjutkan.');
        }

        return $next($request);
    }
}
