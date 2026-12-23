<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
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

        $jumlahLogLebih1Tahun = 0;
        $jumlahLogLebih6Bulan = 0;
        $tanggalLogTertua = null;

        if ($tampilkanLogSensitif) {
            $jumlahLogLebih1Tahun = LogAktivitas::query()
                ->where('created_at', '<', now()->subDays(365))
                ->count();
            $jumlahLogLebih6Bulan = LogAktivitas::query()
                ->where('created_at', '<', now()->subDays(180))
                ->count();
            $logTertuaRaw = LogAktivitas::query()->min('created_at');
            $tanggalLogTertua = $logTertuaRaw ? Carbon::parse($logTertuaRaw)->format('d/m/Y') : null;
        }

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
            'jumlahLogLebih1Tahun' => $jumlahLogLebih1Tahun,
            'jumlahLogLebih6Bulan' => $jumlahLogLebih6Bulan,
            'tanggalLogTertua' => $tanggalLogTertua,
        ]);
    }

    /**
     * Bersihkan rekaman log_aktivitas lama secara manual (khusus Admin).
     */
    public function bersihkan(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user !== null && $user->hasRole('admin'), 403, 'Hanya Administrator yang memiliki izin untuk membersihkan riwayat aktivitas lama.');

        $validated = $request->validate([
            'rentang_hari' => ['required', 'integer', 'in:180,365,730'],
        ], [
            'rentang_hari.required' => 'Pilih batas usia log yang akan dibersihkan.',
            'rentang_hari.in' => 'Pilihan batas usia log tidak valid.',
        ]);

        $rentangHari = (int) $validated['rentang_hari'];
        $labelRentang = match ($rentangHari) {
            180 => '6 bulan (180 hari)',
            730 => '2 tahun (730 hari)',
            default => '1 tahun ajaran (365 hari)',
        };

        $batasWaktu = now()->subDays($rentangHari);
        $totalTarget = LogAktivitas::query()
            ->where('created_at', '<', $batasWaktu)
            ->count();

        if ($totalTarget === 0) {
            return redirect()
                ->route('admin.log-aktivitas.index')
                ->with('warning', "Tidak ditemukan rekaman log aktivitas yang lebih lama dari {$labelRentang}.");
        }

        $totalDihapus = 0;
        do {
            $ids = LogAktivitas::query()
                ->where('created_at', '<', $batasWaktu)
                ->orderBy('id')
                ->limit(1000)
                ->pluck('id');

            if ($ids->isEmpty()) {
                break;
            }

            $totalDihapus += LogAktivitas::query()
                ->whereIn('id', $ids)
                ->delete();
        } while ($ids->count() === 1000);

        LogAktivitas::catat(
            aksi: 'BERSIHKAN_LOG_LAMA',
            modul: 'log_aktivitas',
            deskripsi: "Membersihkan {$totalDihapus} rekaman log aktivitas yang lebih lama dari {$labelRentang} (sebelum {$batasWaktu->format('d/m/Y H:i')} WIB).",
            tabelReferensi: 'log_aktivitas',
            dataBaru: [
                'rentang_hari' => $rentangHari,
                'batas_waktu' => $batasWaktu->toDateTimeString(),
                'jumlah_dihapus' => $totalDihapus,
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.log-aktivitas.index')
            ->with('success', 'Berhasil membersihkan '.number_format($totalDihapus)." rekaman log aktivitas yang lebih lama dari {$labelRentang}.");
    }

    private function bersihkanTanggal(string $nilai): ?string
    {
        if ($nilai === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        return $nilai;
    }
}