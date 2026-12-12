<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SwitchRoleRequest;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class RoleSwitcherController extends Controller
{
    /**
     * Alihkan peran aktif pengguna pada sesi berjalan tanpa logout.
     */
    public function __invoke(SwitchRoleRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $targetRole = (string) $request->validated('role');

        if (! $user->hasRole($targetRole)) {
            abort(403, 'Akun Anda tidak memiliki kewenangan untuk beralih ke peran tersebut.');
        }

        $previousRole = $user->activeRole();

        if ($previousRole !== $targetRole) {
            $request->session()->put('active_role', $targetRole);

            LogAktivitas::catat(
                aksi: 'SWITCH_ROLE',
                modul: 'Autentikasi',
                deskripsi: "Pengguna {$user->nama_lengkap} beralih peran aktif dari ".User::labelForRole($previousRole).' menjadi '.User::labelForRole($targetRole).'.',
                tabelReferensi: 'users',
                referensiId: $user->id,
                dataLama: ['active_role' => $previousRole],
                dataBaru: ['active_role' => $targetRole],
                userId: $user->id,
                request: $request,
            );
        } else {
            $request->session()->put('active_role', $targetRole);
        }

        return redirect()
            ->route(User::dashboardRouteForRole($targetRole))
            ->with('success', 'Peran aktif berhasil dialihkan menjadi '.User::labelForRole($targetRole).'.');
    }
}
