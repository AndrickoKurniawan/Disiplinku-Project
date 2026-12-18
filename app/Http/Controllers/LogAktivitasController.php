<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogAktivitasController extends Controller
{
    /**
     * Halaman riwayat log_aktivitas (audit trail sistem) untuk Admin dan Kepala Sekolah.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $prefixRute = ($request->routeIs('kepala-sekolah.*') && $user->hasRole('kepala_sekolah'))
            ? 'kepala-sekolah'
            : ($user->hasRole('admin') ? 'admin' : 'kepala-sekolah');
        $labelPeran = $user->rolesSummaryLabel(' • ');

        $userId = $request->integer('user_id');
        $modul = $request->string('modul')->trim()->value();
        $kataKunci = $request->string('q')->trim()->value();
        $tanggalMulai = $this->bersihkanTanggal($request->string('tanggal_mulai')->trim()->value());
        $tanggalSelesai = $this->bersihkanTanggal($request->string('tanggal_selesai')->trim()->value());

        if ($tanggalMulai !== null && $tanggalSelesai !== null && $tanggalMulai > $tanggalSelesai) {
            [$tanggalMulai, $tanggalSelesai] = [$tanggalSelesai, $tanggalMulai];
        }

        $tampilkanLogSensitif = $prefixRute === 'admin' && $user->hasRole('admin');

        $query = LogAktivitas::query()
            ->with('user.roles')
            ->when(! $tampilkanLogSensitif, fn ($q) => $q->tanpaAktivitasPassword())
            ->when($userId > 0, fn ($q) => $q->where('user_id', $userId))
            ->when($modul !== '', fn ($q) => $q->where('modul', $modul))
            ->when($tanggalMulai !== null, fn ($q) => $q->whereDate('created_at', '>=', $tanggalMulai))
            ->when($tanggalSelesai !== null, fn ($q) => $q->whereDate('created_at', '<=', $tanggalSelesai))
            ->when($kataKunci !== '', function ($q) use ($kataKunci, $tampilkanLogSensitif): void {
                $q->where(function ($sub) use ($kataKunci, $tampilkanLogSensitif): void {
                    $sub->where('aksi', 'like', "%{$kataKunci}%")
                        ->orWhere('deskripsi', 'like', "%{$kataKunci}%");

                    if ($tampilkanLogSensitif) {
                        $sub->orWhere('ip_address', 'like', "%{$kataKunci}%");
                    }
                });
            });

        $daftarLog = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        if (! $tampilkanLogSensitif) {
            $daftarLog->getCollection()->transform(function (LogAktivitas $log): LogAktivitas {
                $log->ip_address = null;

                return $log;
            });
        }

        $daftarPengguna = User::query()
            ->with('roles')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'role']);

        $daftarModul = LogAktivitas::query()
            ->when(! $tampilkanLogSensitif, fn ($q) => $q->tanpaAktivitasPassword())
            ->whereNotNull('modul')
            ->where('modul', '<>', '')
            ->distinct()
            ->orderBy('modul')
            ->pluck('modul');

        return view('log-aktivitas.index', [
            'prefixRute' => $prefixRute,
            'labelPeran' => $labelPeran,
            'daftarLog' => $daftarLog,
            'daftarPengguna' => $daftarPengguna,
            'daftarModul' => $daftarModul,
            'userId' => $userId,
            'modul' => $modul,
            'kataKunci' => $kataKunci,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'tampilkanLogSensitif' => $tampilkanLogSensitif,
        ]);
    }

    private function bersihkanTanggal(string $nilai): ?string
    {
        if ($nilai === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        return $nilai;
    }
}
