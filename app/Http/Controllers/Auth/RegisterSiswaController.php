<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CompleteSiswaActivationRequest;
use App\Http\Requests\Auth\VerifySiswaActivationRequest;
use App\Models\AnggotaKelas;
use App\Models\LogAktivitas;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterSiswaController extends Controller
{
    public const SESSION_KEY = 'aktivasi_siswa';

    private const PESAN_GAGAL_GENERIK = 'Data NIS dan NISN tidak sesuai, status siswa tidak aktif, atau akun sudah pernah diaktifkan. Silakan periksa kembali atau hubungi Tata Usaha / Administrator Sekolah.';

    /**
     * Langkah 1: Tampilkan form verifikasi identitas siswa (NIS + NISN).
     */
    public function showVerifyForm(): View
    {
        return view('auth.register');
    }

    /**
     * Langkah 1: Verifikasi kecocokan NIS + NISN, status aktif, dan belum memiliki akun.
     *
     * @throws ValidationException
     */
    public function verify(VerifySiswaActivationRequest $request): RedirectResponse
    {
        $nis = trim((string) $request->validated('nis'));
        $nisn = trim((string) $request->validated('nisn'));

        $siswa = Siswa::query()->where('nis', $nis)->first();
        $nisnSiswa = $siswa !== null && $siswa->nisn !== null ? trim((string) $siswa->nisn) : '';

        $sudahPunyaAkun = $siswa !== null && User::query()
            ->where(function ($query) use ($siswa): void {
                $query->where('siswa_id', $siswa->id)
                    ->orWhere('username', $siswa->nis);
            })
            ->exists();

        if (
            $siswa === null
            || $nisnSiswa === ''
            || ! hash_equals($nisnSiswa, $nisn)
            || $siswa->status_siswa !== 'aktif'
            || $sudahPunyaAkun
        ) {
            throw ValidationException::withMessages([
                'nis' => self::PESAN_GAGAL_GENERIK,
            ]);
        }

        session([
            self::SESSION_KEY => [
                'siswa_id' => (int) $siswa->id,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ]);

        return redirect()->route('register.password');
    }

    /**
     * Langkah 2: Tampilkan konfirmasi identitas siswa dan form pembuatan kata sandi.
     */
    public function showPasswordForm(Request $request): View|RedirectResponse
    {
        $sesi = $request->session()->get(self::SESSION_KEY);

        if (! $this->sesiMasihBerlaku($sesi)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('register')
                ->with('warning', 'Sesi verifikasi aktivasi telah berakhir. Silakan masukkan kembali NIS dan NISN Anda.');
        }

        $siswa = Siswa::query()->find((int) $sesi['siswa_id']);

        if ($siswa === null || $siswa->status_siswa !== 'aktif' || $this->siswaSudahPunyaAkun($siswa)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('register')
                ->withErrors(['nis' => self::PESAN_GAGAL_GENERIK]);
        }

        $tahunAjaranAktif = Semester::query()->aktif()->value('tahun_ajaran');

        $anggotaAktif = AnggotaKelas::query()
            ->with('kelas')
            ->where('siswa_id', $siswa->id)
            ->where('aktif', true)
            ->when($tahunAjaranAktif !== null, fn ($q) => $q->where('tahun_ajaran', $tahunAjaranAktif))
            ->first()
            ?? AnggotaKelas::query()
                ->with('kelas')
                ->where('siswa_id', $siswa->id)
                ->where('aktif', true)
                ->orderByDesc('tahun_ajaran')
                ->first();

        return view('auth.register-password', [
            'siswa' => $siswa,
            'namaKelas' => $anggotaAktif?->kelas?->nama_kelas ?? 'Belum Ditempatkan',
        ]);
    }

    /**
     * Batalkan proses aktivasi ("Bukan data saya / Ganti NIS") dan bersihkan sesi.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('register')
            ->with('status', 'Verifikasi dibatalkan. Silakan masukkan NIS dan NISN Anda yang benar.');
    }

    /**
     * Langkah 2: Simpan akun siswa baru dalam transaksi database dan otomatis login ke Portal Siswa.
     */
    public function complete(CompleteSiswaActivationRequest $request): RedirectResponse
    {
        $sesi = $request->session()->get(self::SESSION_KEY);

        if (! $this->sesiMasihBerlaku($sesi)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('register')
                ->with('warning', 'Sesi verifikasi aktivasi telah berakhir. Silakan masukkan kembali NIS dan NISN Anda.');
        }

        $siswaId = (int) $sesi['siswa_id'];
        $validated = $request->validated();
        $email = isset($validated['email']) && trim((string) $validated['email']) !== ''
            ? trim((string) $validated['email'])
            : null;
        $passwordPlain = (string) $validated['password'];

        $user = DB::transaction(function () use ($siswaId, $email, $passwordPlain, $request): ?User {
            $siswa = Siswa::query()->whereKey($siswaId)->lockForUpdate()->first();

            if ($siswa === null || $siswa->status_siswa !== 'aktif') {
                return null;
            }

            $sudahAda = User::query()
                ->where(function ($query) use ($siswa): void {
                    $query->where('siswa_id', $siswa->id)
                        ->orWhere('username', $siswa->nis);
                })
                ->lockForUpdate()
                ->exists();

            if ($sudahAda) {
                return null;
            }

            $userBaru = User::query()->create([
                'siswa_id' => $siswa->id,
                'guru_id' => null,
                'username' => $siswa->nis,
                'nama_lengkap' => $siswa->nama_siswa,
                'email' => $email,
                'password_hash' => $passwordPlain,
                'role' => 'siswa',
                'wajib_ganti_password' => false,
                'password_diubah_pada' => now(),
                'aktif' => true,
                'terakhir_login' => now(),
            ]);

            UserRole::query()->create([
                'user_id' => $userBaru->id,
                'role' => 'siswa',
            ]);

            $request->session()->forget(self::SESSION_KEY);

            LogAktivitas::catat(
                aksi: 'AKTIVASI_AKUN_SISWA',
                modul: 'Autentikasi',
                deskripsi: "Siswa {$siswa->nama_siswa} (NIS {$siswa->nis}) berhasil mengaktifkan akun Portal Siswa.",
                tabelReferensi: 'users',
                referensiId: $userBaru->id,
                dataBaru: [
                    'siswa_id' => $siswa->id,
                    'username' => $userBaru->username,
                    'nama_lengkap' => $userBaru->nama_lengkap,
                    'email' => $userBaru->email,
                    'role' => 'siswa',
                ],
                userId: $userBaru->id,
                request: $request,
            );

            return $userBaru;
        });

        if ($user === null) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('register')
                ->withErrors(['nis' => self::PESAN_GAGAL_GENERIK]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('siswa.dashboard')
            ->with(
                'success',
                "Selamat datang, {$user->nama_lengkap}! Akun Anda berhasil diaktifkan. Untuk masuk berikutnya, gunakan NIS ({$user->username}) dan kata sandi Anda."
            );
    }

    private function sesiMasihBerlaku(mixed $sesi): bool
    {
        if (! is_array($sesi) || empty($sesi['siswa_id']) || empty($sesi['expires_at'])) {
            return false;
        }

        return (int) $sesi['expires_at'] >= now()->timestamp;
    }

    private function siswaSudahPunyaAkun(Siswa $siswa): bool
    {
        return User::query()
            ->where(function ($query) use ($siswa): void {
                $query->where('siswa_id', $siswa->id)
                    ->orWhere('username', $siswa->nis);
            })
            ->exists();
    }
}
