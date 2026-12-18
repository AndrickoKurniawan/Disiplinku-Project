<?php

use App\Http\Controllers\Admin\AnggotaKelasController;
use App\Http\Controllers\Admin\AturanSanksiController;
use App\Http\Controllers\Admin\AturanSanksiPoinController;
use App\Http\Controllers\Admin\AturanSpController;
use App\Http\Controllers\Admin\GuruController;
use App\Http\Controllers\Admin\JenisPelanggaranController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\MapelController;
use App\Http\Controllers\Admin\PengampuController;
use App\Http\Controllers\Admin\PengaturanSekolahController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuruMapel\AbsensiController;
use App\Http\Controllers\GuruMapel\RekapAbsensiController;
use App\Http\Controllers\KasusController;
use App\Http\Controllers\KepalaSekolahController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\MonitoringAbsensiController;
use App\Http\Controllers\MonitoringPoinController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SaldoAwalAbsensiController;
use App\Http\Controllers\SuratPanggilanController;
use App\Http\Controllers\SuratPeringatanController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

    Route::get('/lupa-sandi', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-sandi/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-sandi', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:10,1')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/ganti-password', [ProfilController::class, 'editForcePassword'])->name('password.force.edit');
    Route::put('/ganti-password', [ProfilController::class, 'updateForcePassword'])->name('password.force.update');
});

Route::middleware(['auth', 'force.password'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password.update');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function (): void {
            Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

            // Semester
            Route::patch('semester/{semester}/aktifkan', [SemesterController::class, 'aktifkanSemester'])->name('semester.aktifkan');
            Route::resource('semester', SemesterController::class)->except('show')->parameters(['semester' => 'semester']);

            // Guru, akun pengguna & multi-role
            Route::resource('guru', GuruController::class)->except('show')->parameters(['guru' => 'guru']);
            Route::patch('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
            Route::resource('users', UserController::class)->except('show');

            // Kelas, anggota kelas & siswa
            Route::resource('kelas', KelasController::class)->except('show')->parameters(['kelas' => 'kelas']);

            Route::get('anggota-kelas', [AnggotaKelasController::class, 'index'])->name('anggota-kelas.index');
            Route::post('anggota-kelas', [AnggotaKelasController::class, 'store'])->name('anggota-kelas.store');
            Route::post('anggota-kelas/salin', [AnggotaKelasController::class, 'salin'])->name('anggota-kelas.salin');
            Route::get('anggota-kelas/impor', [AnggotaKelasController::class, 'formImpor'])->name('anggota-kelas.import');
            Route::post('anggota-kelas/impor', [AnggotaKelasController::class, 'impor'])->name('anggota-kelas.import.store');
            Route::get('anggota-kelas/template', [AnggotaKelasController::class, 'unduhTemplate'])->name('anggota-kelas.template');
            Route::put('anggota-kelas/{anggotaKelas}', [AnggotaKelasController::class, 'update'])->name('anggota-kelas.update');
            Route::delete('anggota-kelas/{anggotaKelas}', [AnggotaKelasController::class, 'destroy'])->name('anggota-kelas.destroy');

            Route::get('siswa/impor', [SiswaController::class, 'formImpor'])->name('siswa.import');
            Route::post('siswa/impor', [SiswaController::class, 'impor'])->name('siswa.import.store');
            Route::get('siswa/template', [SiswaController::class, 'unduhTemplate'])->name('siswa.template');
            Route::resource('siswa', SiswaController::class)->except('show')->parameters(['siswa' => 'siswa']);

            // Mapel & pengampu
            Route::resource('mapel', MapelController::class)->except('show')->parameters(['mapel' => 'mapel']);
            Route::resource('pengampu', PengampuController::class)->except('show')->parameters(['pengampu' => 'pengampu']);

            // Tata tertib, aturan sanksi & pengaturan sekolah
            Route::patch('jenis-pelanggaran/{jenis_pelanggaran}/toggle', [JenisPelanggaranController::class, 'toggle'])->name('jenis-pelanggaran.toggle');
            Route::resource('jenis-pelanggaran', JenisPelanggaranController::class)->except('show');

            Route::get('aturan-sanksi', [AturanSanksiController::class, 'index'])->name('aturan-sanksi.index');
            Route::resource('aturan-sanksi/sp', AturanSpController::class)->except(['index', 'show'])
                ->names('aturan-sanksi.sp')->parameters(['sp' => 'aturan_sp']);
            Route::resource('aturan-sanksi/poin', AturanSanksiPoinController::class)->except(['index', 'show'])
                ->names('aturan-sanksi.poin')->parameters(['poin' => 'aturan_sanksi_poin']);

            Route::get('pengaturan', [PengaturanSekolahController::class, 'index'])->name('pengaturan.index');
            Route::put('pengaturan', [PengaturanSekolahController::class, 'update'])->name('pengaturan.update');

            // Kasus pelanggaran & monitoring poin tahunan
            Route::get('kasus', [KasusController::class, 'index'])->name('kasus.index');
            Route::get('kasus/buat', [KasusController::class, 'create'])->name('kasus.create');
            Route::post('kasus', [KasusController::class, 'store'])->name('kasus.store');
            Route::get('kasus/{kasus}', [KasusController::class, 'show'])->name('kasus.show');
            Route::post('kasus/{kasus}/tindak-lanjut', [KasusController::class, 'storeTindakLanjut'])->name('kasus.tindak-lanjut.store');
            Route::patch('kasus/{kasus}/status', [KasusController::class, 'updateStatus'])->name('kasus.status.update');
            Route::post('kasus/{kasus}/lampiran', [KasusController::class, 'storeLampiran'])->name('kasus.lampiran.store');
            Route::get('kasus/{kasus}/lampiran/{lampiran}/preview', [KasusController::class, 'previewLampiran'])->name('kasus.lampiran.preview');
            Route::get('kasus/{kasus}/lampiran/{lampiran}/download', [KasusController::class, 'downloadLampiran'])->name('kasus.lampiran.download');
            Route::delete('kasus/{kasus}/lampiran/{lampiran}', [KasusController::class, 'destroyLampiran'])->name('kasus.lampiran.destroy');
            Route::get('monitoring-poin', [MonitoringPoinController::class, 'index'])->name('monitoring-poin.index');

            // Laporan & Export serta Audit Log Aktivitas
            Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
            Route::get('laporan/excel', [LaporanController::class, 'exportExcel'])->name('laporan.excel');
            Route::get('laporan/pdf', [LaporanController::class, 'cetakPdf'])->name('laporan.pdf');
            Route::get('log-aktivitas', [LogAktivitasController::class, 'index'])->name('log-aktivitas.index');
        });

    Route::prefix('guru-mapel')
        ->name('guru-mapel.')
        ->middleware('role:guru_mapel')
        ->group(function (): void {
            Route::get('/dashboard', [DashboardController::class, 'guruMapel'])->name('dashboard');

            Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
            Route::get('/absensi/{pengampu}/riwayat', [AbsensiController::class, 'riwayat'])->name('absensi.riwayat');
            Route::get('/absensi/{pengampu}/pertemuan/buat', [AbsensiController::class, 'create'])->name('absensi.create');
            Route::post('/absensi/{pengampu}/pertemuan', [AbsensiController::class, 'store'])->name('absensi.store');
            Route::get('/absensi/{pengampu}/pertemuan/{pertemuan}/edit', [AbsensiController::class, 'edit'])->name('absensi.edit');
            Route::put('/absensi/{pengampu}/pertemuan/{pertemuan}', [AbsensiController::class, 'update'])->name('absensi.update');
            Route::delete('/absensi/{pengampu}/pertemuan/{pertemuan}', [AbsensiController::class, 'destroy'])->name('absensi.destroy');

            Route::get('/rekap', [RekapAbsensiController::class, 'index'])->name('rekap.index');
            Route::get('/rekap/matriks-bulanan', [RekapAbsensiController::class, 'matriksBulanan'])->name('rekap.matriks');
            Route::get('/rekap/matriks-bulanan/cetak-pdf', [RekapAbsensiController::class, 'cetakMatriksPdf'])->name('rekap.matriks.cetak-pdf');
            Route::get('/rekap/matriks-bulanan/export-excel', [RekapAbsensiController::class, 'exportMatriksExcel'])->name('rekap.matriks.export-excel');
            Route::get('/rekap/cetak-pdf', [LaporanController::class, 'cetakRekapGuruMapelPdf'])->name('rekap.cetak-pdf');
            Route::get('/rekap/export-excel', [LaporanController::class, 'exportRekapGuruMapelExcel'])->name('rekap.export-excel');

            Route::get('/kasus', [KasusController::class, 'index'])->name('kasus.index');
            Route::get('/kasus/buat', [KasusController::class, 'create'])->name('kasus.create');
            Route::post('/kasus', [KasusController::class, 'store'])->name('kasus.store');
            Route::get('/kasus/{kasus}', [KasusController::class, 'show'])->name('kasus.show');
            Route::post('/kasus/{kasus}/lampiran', [KasusController::class, 'storeLampiran'])->name('kasus.lampiran.store');
            Route::get('/kasus/{kasus}/lampiran/{lampiran}/preview', [KasusController::class, 'previewLampiran'])->name('kasus.lampiran.preview');
            Route::get('/kasus/{kasus}/lampiran/{lampiran}/download', [KasusController::class, 'downloadLampiran'])->name('kasus.lampiran.download');
            Route::delete('/kasus/{kasus}/lampiran/{lampiran}', [KasusController::class, 'destroyLampiran'])->name('kasus.lampiran.destroy');
        });

    Route::prefix('wali-kelas')
        ->name('wali-kelas.')
        ->middleware('role:wali_kelas')
        ->group(function (): void {
            Route::get('/dashboard', [DashboardController::class, 'waliKelas'])->name('dashboard');

            Route::get('/monitoring', [MonitoringAbsensiController::class, 'monitoring'])->name('monitoring.index');
            Route::get('/perlu-sp', [MonitoringAbsensiController::class, 'perluSp'])->name('perlu-sp.index');
            Route::get('/saldo-awal', [SaldoAwalAbsensiController::class, 'index'])->name('saldo-awal.index');
            Route::post('/saldo-awal', [SaldoAwalAbsensiController::class, 'store'])->name('saldo-awal.store');
            Route::put('/saldo-awal/{saldoAwalAbsensi}', [SaldoAwalAbsensiController::class, 'update'])->name('saldo-awal.update');
            Route::delete('/saldo-awal/{saldoAwalAbsensi}', [SaldoAwalAbsensiController::class, 'destroy'])->name('saldo-awal.destroy');

            Route::get('/kasus', [KasusController::class, 'index'])->name('kasus.index');
            Route::get('/kasus/buat', [KasusController::class, 'create'])->name('kasus.create');
            Route::post('/kasus', [KasusController::class, 'store'])->name('kasus.store');
            Route::get('/kasus/{kasus}', [KasusController::class, 'show'])->name('kasus.show');
            Route::post('/kasus/{kasus}/tindak-lanjut', [KasusController::class, 'storeTindakLanjut'])->name('kasus.tindak-lanjut.store');
            Route::patch('/kasus/{kasus}/status', [KasusController::class, 'updateStatus'])->name('kasus.status.update');
            Route::post('/kasus/{kasus}/lampiran', [KasusController::class, 'storeLampiran'])->name('kasus.lampiran.store');
            Route::get('/kasus/{kasus}/lampiran/{lampiran}/preview', [KasusController::class, 'previewLampiran'])->name('kasus.lampiran.preview');
            Route::get('/kasus/{kasus}/lampiran/{lampiran}/download', [KasusController::class, 'downloadLampiran'])->name('kasus.lampiran.download');
            Route::delete('/kasus/{kasus}/lampiran/{lampiran}', [KasusController::class, 'destroyLampiran'])->name('kasus.lampiran.destroy');
            Route::get('/monitoring-poin', [MonitoringPoinController::class, 'index'])->name('monitoring-poin.index');

            // Surat Peringatan (SP1, SP2, SP3) & Surat Panggilan Orang Tua
            Route::get('/surat-peringatan', [SuratPeringatanController::class, 'index'])->name('surat-peringatan.index');
            Route::get('/surat-peringatan/buat', [SuratPeringatanController::class, 'create'])->name('surat-peringatan.create');
            Route::post('/surat-peringatan', [SuratPeringatanController::class, 'store'])->name('surat-peringatan.store');
            Route::get('/surat-peringatan/{suratPeringatan}', [SuratPeringatanController::class, 'show'])->name('surat-peringatan.show');
            Route::patch('/surat-peringatan/{suratPeringatan}/status', [SuratPeringatanController::class, 'updateStatus'])->name('surat-peringatan.status.update');
            Route::get('/surat-peringatan/{suratPeringatan}/pdf', [SuratPeringatanController::class, 'cetakPdf'])->name('surat-peringatan.pdf');

            Route::get('/surat-panggilan', [SuratPanggilanController::class, 'index'])->name('surat-panggilan.index');
            Route::get('/surat-panggilan/buat', [SuratPanggilanController::class, 'create'])->name('surat-panggilan.create');
            Route::post('/surat-panggilan', [SuratPanggilanController::class, 'store'])->name('surat-panggilan.store');
            Route::get('/surat-panggilan/{suratPanggilan}', [SuratPanggilanController::class, 'show'])->name('surat-panggilan.show');
            Route::patch('/surat-panggilan/{suratPanggilan}/status', [SuratPanggilanController::class, 'updateStatus'])->name('surat-panggilan.status.update');
            Route::get('/surat-panggilan/{suratPanggilan}/pdf', [SuratPanggilanController::class, 'cetakPdf'])->name('surat-panggilan.pdf');

            // Laporan & Export Kelas Binaan
            Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
            Route::get('/laporan/excel', [LaporanController::class, 'exportExcel'])->name('laporan.excel');
            Route::get('/laporan/pdf', [LaporanController::class, 'cetakPdf'])->name('laporan.pdf');
        });

    Route::prefix('bk')
        ->name('bk.')
        ->middleware('role:bk')
        ->group(function (): void {
            Route::get('/dashboard', [DashboardController::class, 'bk'])->name('dashboard');

            Route::get('/monitoring', [MonitoringAbsensiController::class, 'monitoring'])->name('monitoring.index');
            Route::get('/perlu-sp', [MonitoringAbsensiController::class, 'perluSp'])->name('perlu-sp.index');
            Route::get('/saldo-awal', [SaldoAwalAbsensiController::class, 'index'])->name('saldo-awal.index');
            Route::post('/saldo-awal', [SaldoAwalAbsensiController::class, 'store'])->name('saldo-awal.store');
            Route::put('/saldo-awal/{saldoAwalAbsensi}', [SaldoAwalAbsensiController::class, 'update'])->name('saldo-awal.update');
            Route::delete('/saldo-awal/{saldoAwalAbsensi}', [SaldoAwalAbsensiController::class, 'destroy'])->name('saldo-awal.destroy');

            Route::get('/kasus', [KasusController::class, 'index'])->name('kasus.index');
            Route::get('/kasus/buat', [KasusController::class, 'create'])->name('kasus.create');
            Route::post('/kasus', [KasusController::class, 'store'])->name('kasus.store');
            Route::get('/kasus/{kasus}', [KasusController::class, 'show'])->name('kasus.show');
            Route::post('/kasus/{kasus}/tindak-lanjut', [KasusController::class, 'storeTindakLanjut'])->name('kasus.tindak-lanjut.store');
            Route::patch('/kasus/{kasus}/status', [KasusController::class, 'updateStatus'])->name('kasus.status.update');
            Route::post('/kasus/{kasus}/lampiran', [KasusController::class, 'storeLampiran'])->name('kasus.lampiran.store');
            Route::get('/kasus/{kasus}/lampiran/{lampiran}/preview', [KasusController::class, 'previewLampiran'])->name('kasus.lampiran.preview');
            Route::get('/kasus/{kasus}/lampiran/{lampiran}/download', [KasusController::class, 'downloadLampiran'])->name('kasus.lampiran.download');
            Route::delete('/kasus/{kasus}/lampiran/{lampiran}', [KasusController::class, 'destroyLampiran'])->name('kasus.lampiran.destroy');
            Route::get('/monitoring-poin', [MonitoringPoinController::class, 'index'])->name('monitoring-poin.index');

            // Surat Peringatan (SP1, SP2, SP3) & Surat Panggilan Orang Tua
            Route::get('/surat-peringatan', [SuratPeringatanController::class, 'index'])->name('surat-peringatan.index');
            Route::get('/surat-peringatan/buat', [SuratPeringatanController::class, 'create'])->name('surat-peringatan.create');
            Route::post('/surat-peringatan', [SuratPeringatanController::class, 'store'])->name('surat-peringatan.store');
            Route::get('/surat-peringatan/{suratPeringatan}', [SuratPeringatanController::class, 'show'])->name('surat-peringatan.show');
            Route::patch('/surat-peringatan/{suratPeringatan}/status', [SuratPeringatanController::class, 'updateStatus'])->name('surat-peringatan.status.update');
            Route::get('/surat-peringatan/{suratPeringatan}/pdf', [SuratPeringatanController::class, 'cetakPdf'])->name('surat-peringatan.pdf');

            Route::get('/surat-panggilan', [SuratPanggilanController::class, 'index'])->name('surat-panggilan.index');
            Route::get('/surat-panggilan/buat', [SuratPanggilanController::class, 'create'])->name('surat-panggilan.create');
            Route::post('/surat-panggilan', [SuratPanggilanController::class, 'store'])->name('surat-panggilan.store');
            Route::get('/surat-panggilan/{suratPanggilan}', [SuratPanggilanController::class, 'show'])->name('surat-panggilan.show');
            Route::patch('/surat-panggilan/{suratPanggilan}/status', [SuratPanggilanController::class, 'updateStatus'])->name('surat-panggilan.status.update');
            Route::get('/surat-panggilan/{suratPanggilan}/pdf', [SuratPanggilanController::class, 'cetakPdf'])->name('surat-panggilan.pdf');

            // Laporan & Export Konseling BK
            Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
            Route::get('/laporan/excel', [LaporanController::class, 'exportExcel'])->name('laporan.excel');
            Route::get('/laporan/pdf', [LaporanController::class, 'cetakPdf'])->name('laporan.pdf');
        });

    Route::prefix('kepala-sekolah')
        ->name('kepala-sekolah.')
        ->middleware('role:kepala_sekolah')
        ->group(function (): void {
            Route::get('/dashboard', [DashboardController::class, 'kepalaSekolah'])->name('dashboard');
            Route::get('/kepatuhan', [KepalaSekolahController::class, 'kepatuhan'])->name('kepatuhan.index');
            Route::get('/persetujuan-sp', [KepalaSekolahController::class, 'persetujuanSp'])->name('persetujuan-sp.index');
            Route::patch('/persetujuan-sp/{suratPeringatan}', [KepalaSekolahController::class, 'simpanPersetujuanSp'])->name('persetujuan-sp.approve');

            Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
            Route::get('/laporan/excel', [LaporanController::class, 'exportExcel'])->name('laporan.excel');
            Route::get('/laporan/pdf', [LaporanController::class, 'cetakPdf'])->name('laporan.pdf');
            Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log-aktivitas.index');
        });
});