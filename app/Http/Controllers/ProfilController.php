<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profil\UpdatePasswordRequest;
use App\Http\Requests\Profil\UpdateProfilRequest;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfilController extends Controller
{
    /**
     * Tampilkan halaman Profil Saya & Ubah Kata Sandi.
     */
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load([
            'guru',
            'siswa.anggotaKelas' => fn ($q) => $q->where('aktif', true)->with('kelas'),
            'roles',
        ]);

        return view('profil.edit', [
            'user' => $user,
        ]);
    }

    /**
     * Perbarui data profil akun pengguna (serta data kontak Guru bila terhubung).
     */
    public function update(UpdateProfilRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user()->load(['guru', 'siswa']);
        $validated = $request->validated();

        $dataLama = [
            'nama_lengkap' => $user->nama_lengkap,
            'email' => $user->email,
            'no_hp' => $user->guru?->no_hp,
        ];

        $namaLengkap = $user->isSiswa()
            ? ($user->siswa?->nama_siswa ?? $user->nama_lengkap)
            : trim((string) $validated['nama_lengkap']);
        $email = isset($validated['email']) && trim((string) $validated['email']) !== ''
            ? trim((string) $validated['email'])
            : null;
        $noHp = isset($validated['no_hp']) && trim((string) $validated['no_hp']) !== ''
            ? trim((string) $validated['no_hp'])
            : null;

        DB::transaction(function () use ($user, $namaLengkap, $email, $noHp): void {
            $user->update([
                'nama_lengkap' => $namaLengkap,
                'email' => $email,
            ]);

            if ($user->guru !== null) {
                $user->guru->update([
                    'nama_lengkap' => $namaLengkap,
                    'email' => $email,
                    'no_hp' => $noHp,
                ]);
            }
        });

        $dataBaru = [
            'nama_lengkap' => $namaLengkap,
            'email' => $email,
            'no_hp' => $user->guru !== null ? $noHp : null,
        ];

        LogAktivitas::catat(
            aksi: 'UPDATE_PROFIL',
            modul: 'Profil',
            deskripsi: "Pengguna {$user->username} memperbarui informasi profil akun.",
            tabelReferensi: 'users',
            referensiId: $user->id,
            dataLama: $dataLama,
            dataBaru: $dataBaru,
            userId: $user->id,
            request: $request,
        );

        return redirect()
            ->route('profil.edit')
            ->with('success', 'Informasi profil akun Anda berhasil diperbarui.');
    }

    /**
     * Perbarui kolom password_hash pengguna dari halaman Profil.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password_hash' => (string) $request->validated('password'),
            'wajib_ganti_password' => false,
            'password_diubah_pada' => now(),
        ])->save();

        LogAktivitas::catat(
            aksi: 'UBAH_PASSWORD',
            modul: 'Profil',
            deskripsi: "Pengguna {$user->username} memperbarui kata sandi akun.",
            tabelReferensi: 'users',
            referensiId: $user->id,
            userId: $user->id,
            request: $request,
        );

        return redirect()
            ->route('profil.edit')
            ->with('success', 'Kata sandi akun Anda berhasil diperbarui.');
    }

    /**
     * Tampilkan halaman wajib ganti kata sandi pertama kali / pasca-reset Admin.
     */
    public function editForcePassword(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->wajib_ganti_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.ganti-password', [
            'user' => $user,
        ]);
    }

    /**
     * Simpan kata sandi baru saat pemaksaan ganti kata sandi pertama kali.
     */
    public function updateForcePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password_hash' => (string) $request->validated('password'),
            'wajib_ganti_password' => false,
            'password_diubah_pada' => now(),
        ])->save();

        LogAktivitas::catat(
            aksi: 'WAJIB_GANTI_PASSWORD',
            modul: 'Autentikasi',
            deskripsi: "Pengguna {$user->username} menyelesaikan pembaruan kata sandi wajib.",
            tabelReferensi: 'users',
            referensiId: $user->id,
            userId: $user->id,
            request: $request,
        );

        return redirect()
            ->route($user->dashboardRoute())
            ->with('success', 'Kata sandi baru berhasil disimpan. Selamat bertugas di Disiplinku.');
    }
}
