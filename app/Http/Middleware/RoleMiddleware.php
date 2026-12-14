<?php

namespace App\Http\Middleware;

use App\Models\LogAktivitas;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Verifikasi status keaktifan akun serta kepemilikan peran simultan terhadap rute.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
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

        $allowedRoles = [];

        foreach ($roles as $roleGroup) {
            foreach (explode(',', $roleGroup) as $singleRole) {
                $trimmed = trim($singleRole);
                if ($trimmed !== '') {
                    $allowedRoles[] = $trimmed;
                }
            }
        }

        if ($allowedRoles !== [] && ! $user->hasAnyRole($allowedRoles)) {
            abort(
                403,
                'Akun Anda ('.$user->rolesSummaryLabel(' • ').') tidak memiliki izin untuk mengakses halaman tersebut.'
            );
        }

        return $next($request);
    }
}
