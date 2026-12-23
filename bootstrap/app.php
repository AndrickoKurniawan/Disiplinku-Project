<?php

use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn (): string => route('login'));
        $middleware->redirectUsersTo(fn (): string => route('dashboard'));

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'active_role' => RoleMiddleware::class,
            'force.password' => ForcePasswordChange::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return null;
            }

            return back()->with(
                'error',
                'Ukuran berkas yang diunggah melebihi batas maksimal server. Gunakan berkas yang lebih kecil (disarankan di bawah 2 MB).'
            );
        });

        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return null;
            }

            if ($request->is('logout')) {
                return redirect()
                    ->route('login')
                    ->with('status', 'Sesi Anda sudah berakhir. Silakan masuk kembali.');
            }

            $inputAman = $request->except(['password', 'password_confirmation', 'current_password', '_token', '_method']);
            $pesan = 'Sesi formulir telah berakhir karena halaman terlalu lama terbuka. Silakan kirim ulang.';

            if ($request->is('login', 'register*')) {
                return back()->withInput($inputAman)->withErrors(['username' => $pesan]);
            }

            return back()->withInput($inputAman)->with('error', $pesan);
        });

        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return null;
            }

            if ($request->is('logout')) {
                if ($e->getStatusCode() === 419) {
                    return redirect()
                        ->route('login')
                        ->with('status', 'Sesi Anda sudah berakhir. Silakan masuk kembali.');
                }

                if ($e->getStatusCode() === 405 && $request->isMethod('GET')) {
                    return redirect()->route('login');
                }

                return null;
            }

            if ($e->getStatusCode() === 419) {
                $inputAman = $request->except(['password', 'password_confirmation', 'current_password', '_token', '_method']);
                $pesan = 'Sesi formulir telah berakhir karena halaman terlalu lama terbuka. Silakan kirim ulang.';

                if ($request->is('login', 'register*')) {
                    return back()
                        ->withInput($inputAman)
                        ->withErrors(['username' => $pesan]);
                }

                return back()
                    ->withInput($inputAman)
                    ->with('error', $pesan);
            }

            return null;
        });

        $exceptions->render(function (QueryException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*') || $request->isMethodSafe()) {
                return null;
            }

            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            $pesanSql = strtolower($e->getMessage());
            $pesan = null;

            $isDuplikat = in_array($driverCode, [1062, 19], true)
                || ($sqlState === '23000' && (str_contains($pesanSql, 'duplicate entry') || str_contains($pesanSql, 'unique constraint')));

            if ($isDuplikat) {
                $petaDuplikat = [
                    'uq_pertemuan_pengampu_ke' => 'Pertemuan ke- tersebut sudah tercatat untuk kelas dan mata pelajaran ini. Silakan periksa riwayat pertemuan atau gunakan nomor pertemuan berikutnya.',
                    'uq_absensi_pertemuan_siswa' => 'Data absensi siswa pada pertemuan ini sudah tercatat.',
                    'uq_pengampu_kelas_mapel_smt' => 'Penugasan guru pengampu untuk kelas, mata pelajaran, dan semester tersebut sudah ada.',
                    'uq_semester_ta_smt' => 'Data tahun ajaran dan semester tersebut sudah terdaftar.',
                    'uq_kelas_ta_nama' => 'Nama kelas tersebut pada tahun ajaran yang sama sudah terdaftar.',
                    'uq_anggota_kelas_siswa' => 'Siswa tersebut sudah terdaftar di kelas ini.',
                    'uq_anggota_siswa_ta' => 'Siswa tersebut sudah terdaftar di kelas lain pada tahun ajaran yang sama.',
                    'uq_kasus_siswa' => 'Siswa tersebut sudah tercantum dalam kasus pelanggaran ini.',
                    'uq_counter_jenis_tahun' => 'Penomoran surat sedang diproses bersamaan. Silakan klik simpan sekali lagi.',
                    'users_username_unique' => 'Nama pengguna (username) tersebut sudah digunakan oleh akun lain.',
                    'users_email_unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
                    'users_guru_id_unique' => 'Data guru tersebut sudah terhubung dengan akun pengguna lain.',
                    'users_siswa_id_unique' => 'Siswa tersebut sudah memiliki akun portal siswa.',
                    'guru_nip_unique' => 'NIP guru tersebut sudah terdaftar di sistem.',
                    'guru_nuptk_unique' => 'NUPTK guru tersebut sudah terdaftar di sistem.',
                    'siswa_nis_unique' => 'NIS siswa tersebut sudah terdaftar di sistem.',
                    'siswa_nisn_unique' => 'NISN siswa tersebut sudah terdaftar di sistem.',
                    'mapel_kode_mapel_unique' => 'Kode mata pelajaran tersebut sudah digunakan.',
                    'jenis_pelanggaran_kode_unique' => 'Kode pasal tata tertib tersebut sudah digunakan.',
                    'aturan_sp_tingkat_sp_unique' => 'Tingkat SP tersebut sudah terdaftar pada aturan sanksi.',
                    'aturan_sanksi_poin_jenjang_unique' => 'Jenjang sanksi poin tersebut sudah terdaftar.',
                    'aturan_sanksi_poin_batas_poin_unique' => 'Batas poin tersebut sudah digunakan pada aturan sanksi lain.',
                    'kasus_kode_kasus_unique' => 'Kode kasus sedang diproses bersamaan. Silakan coba simpan kembali.',
                    'surat_peringatan_nomor_surat_unique' => 'Nomor Surat Peringatan sudah terpakai atau terklik ganda. Silakan periksa daftar SP terlebih dahulu.',
                    'surat_panggilan_nomor_surat_unique' => 'Nomor Surat Panggilan sudah terpakai atau terklik ganda. Silakan periksa daftar Surat Panggilan terlebih dahulu.',
                ];

                $pesan = 'Data yang dikirim sudah terdaftar di sistem atau tombol simpan terklik ganda. Silakan periksa data terlebih dahulu sebelum mencoba lagi.';

                foreach ($petaDuplikat as $kunci => $keterangan) {
                    if (str_contains($pesanSql, $kunci)) {
                        $pesan = $keterangan;
                        break;
                    }
                }
            } elseif ($driverCode === 1451 || ($sqlState === '23000' && str_contains($pesanSql, 'foreign key constraint fails') && $request->isMethod('DELETE'))) {
                $pesan = 'Data tidak dapat dihapus karena masih digunakan atau terhubung dengan data lain di sistem.';
            } elseif ($driverCode === 1406) {
                $pesan = 'Ada isian teks yang melebihi batas panjang karakter. Silakan persingkat isian lalu simpan kembali.';
            } elseif (in_array($driverCode, [1040, 1203, 1205, 1213, 2002, 2006], true)) {
                $pesan = 'Koneksi ke server database sedang sibuk sesaat. Silakan tunggu beberapa detik lalu klik simpan kembali.';
            }

            if ($pesan === null) {
                return null;
            }

            if ($request->isMethod('DELETE')) {
                return back()->with('error', $pesan);
            }

            $inputAman = $request->except(['password', 'password_confirmation', 'current_password', '_token', '_method']);

            if ($request->is('login', 'register*')) {
                return back()
                    ->withInput($inputAman)
                    ->withErrors(['username' => $pesan])
                    ->with('error', $pesan);
            }

            return back()
                ->withInput($inputAman)
                ->with('error', $pesan);
        });
    })->create();