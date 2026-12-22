<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profil\UpdateAvatarRequest;
use App\Http\Requests\Profil\UpdatePasswordRequest;
use App\Http\Requests\Profil\UpdateProfilRequest;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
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
     * Unggah atau perbarui foto profil (avatar) pengguna ke public/uploads/avatars.
     */
    public function updateAvatar(UpdateAvatarRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $file = $request->file('avatar');

        $direktoriTujuan = public_path('uploads/avatars');
        if (! File::isDirectory($direktoriTujuan)) {
            File::makeDirectory($direktoriTujuan, 0755, true);
        }

        $ekstensi = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        if (! in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ekstensi = 'jpg';
        }
        if ($ekstensi === 'jpeg') {
            $ekstensi = 'jpg';
        }

        $avatarLama = $user->avatar;
        $filename = "avatar_{$user->id}_".now()->timestamp.'.'.$ekstensi;
        if ($avatarLama === $filename || File::isFile($direktoriTujuan.'/'.$filename)) {
            $filename = "avatar_{$user->id}_".now()->timestamp.'_'.Str::lower(Str::random(4)).'.'.$ekstensi;
        }

        $file->move(public_path('uploads/avatars'), $filename);

        if (filled($avatarLama) && $avatarLama !== $filename) {
            $namaFileLama = basename(trim((string) $avatarLama));
            $pathLama = public_path('uploads/avatars/'.$namaFileLama);
            if ($namaFileLama !== '' && $namaFileLama !== '.' && $namaFileLama !== '..' && File::isFile($pathLama)) {
                File::delete($pathLama);
            }
        }

        $user->update([
            'avatar' => $filename,
        ]);

        LogAktivitas::catat(
            aksi: 'UPDATE_AVATAR',
            modul: 'Profil',
            deskripsi: "Pengguna {$user->username} memperbarui foto profil akun.",
            tabelReferensi: 'users',
            referensiId: $user->id,
            dataLama: ['avatar' => $avatarLama],
            dataBaru: ['avatar' => $filename],
            userId: $user->id,
            request: $request,
        );

        return redirect()
            ->route('profil.edit')
            ->with('success', 'Foto profil akun Anda berhasil diperbarui.');
    }

    /**
     * Hapus foto profil pengguna beserta file fisiknya di server.
     */
    public function destroyAvatar(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $avatarLama = $user->avatar;

        if (! filled($avatarLama)) {
            return redirect()
                ->route('profil.edit')
                ->with('warning', 'Anda belum memiliki foto profil untuk dihapus.');
        }

        $user->hapusFileAvatar();

        $user->update([
            'avatar' => null,
        ]);

        LogAktivitas::catat(
            aksi: 'HAPUS_AVATAR',
            modul: 'Profil',
            deskripsi: "Pengguna {$user->username} menghapus foto profil akun.",
            tabelReferensi: 'users',
            referensiId: $user->id,
            dataLama: ['avatar' => $avatarLama],
            dataBaru: ['avatar' => null],
            userId: $user->id,
            request: $request,
        );

        return redirect()
            ->route('profil.edit')
            ->with('success', 'Foto profil akun Anda berhasil dihapus.');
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
