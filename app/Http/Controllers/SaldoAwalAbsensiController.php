<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\SaldoAwalAbsensi;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaldoAwalAbsensiController extends Controller
{
    /**
     * Kelola saldo awal absensi (S, I, A) bagi siswa pindahan di tengah semester.
     */
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $isWaliKelas = ! $user->hasRole('bk') && $user->hasRole('wali_kelas');
        $prefixRute = $this->tentukanPrefixRute($request);
        $labelPeran = $user->rolesSummaryLabel(' • ');

        $daftarSemester = Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
        $semesterAktif = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));

        $kelasIds = $this->kelasIdsWali($isWaliKelas, $user->guru_id);

        $daftarAnggota = AnggotaKelas::query()
            ->with(['siswa', 'kelas'])
            ->where('aktif', true)
            ->when($isWaliKelas, function ($q) use ($kelasIds): void {
                if (empty($kelasIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('kelas_id', $kelasIds);
                }
            })
            ->get()
            ->filter(fn (AnggotaKelas $a) => $a->siswa !== null)
            ->sortBy(fn (AnggotaKelas $a) => ($a->kelas?->nama_kelas ?? '').' '.$a->siswa->nama_siswa)
            ->values();

        $siswaIds = $daftarAnggota->pluck('siswa_id')->unique()->all();

        $daftarSaldo = SaldoAwalAbsensi::query()
            ->with(['siswa.anggotaKelas.kelas', 'mapel', 'semester'])
            ->where('semester_id', $semesterId)
            ->when($isWaliKelas, function ($q) use ($siswaIds): void {
                if (empty($siswaIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('siswa_id', $siswaIds);
                }
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('monitoring-absensi.saldo-awal', [
            'prefixRute' => $prefixRute,
            'labelPeran' => $labelPeran,
            'isWaliKelas' => $isWaliKelas,
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterId,
            'daftarAnggota' => $daftarAnggota,
            'daftarMapel' => Mapel::query()->where('aktif', true)->orderBy('nama_mapel')->get(),
            'daftarSaldo' => $daftarSaldo,
        ]);
    }

    /**
     * Simpan atau perbarui saldo awal absensi siswa pindahan.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'semester_id' => ['required', 'exists:semester,id'],
            'siswa_id' => ['required', 'exists:siswa,id'],
            'mapel_id' => ['required', 'exists:mapel,id'],
            'sakit' => ['required', 'integer', 'min:0', 'max:200'],
            'izin' => ['required', 'integer', 'min:0', 'max:200'],
            'alfa' => ['required', 'integer', 'min:0', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->pastikanSiswaBolehDiakses($request, (int) $validated['siswa_id']);

        SaldoAwalAbsensi::query()->updateOrCreate(
            [
                'siswa_id' => $validated['siswa_id'],
                'mapel_id' => $validated['mapel_id'],
                'semester_id' => $validated['semester_id'],
            ],
            [
                'sakit' => $validated['sakit'],
                'izin' => $validated['izin'],
                'alfa' => $validated['alfa'],
                'catatan' => $validated['catatan'] ?? null,
            ]
        );

        $prefixRute = $this->tentukanPrefixRute($request);

        return redirect()
            ->route($prefixRute.'.saldo-awal.index', ['semester_id' => $validated['semester_id']])
            ->with('success', 'Saldo awal absensi siswa pindahan berhasil disimpan.');
    }

    /**
     * Perbarui data saldo awal absensi yang sudah ada.
     */
    public function update(Request $request, SaldoAwalAbsensi $saldoAwalAbsensi): RedirectResponse
    {
        $this->pastikanSiswaBolehDiakses($request, (int) $saldoAwalAbsensi->siswa_id);

        $validated = $request->validate([
            'sakit' => ['required', 'integer', 'min:0', 'max:200'],
            'izin' => ['required', 'integer', 'min:0', 'max:200'],
            'alfa' => ['required', 'integer', 'min:0', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $saldoAwalAbsensi->update($validated);

        $prefixRute = $this->tentukanPrefixRute($request);

        return redirect()
            ->route($prefixRute.'.saldo-awal.index', ['semester_id' => $saldoAwalAbsensi->semester_id])
            ->with('success', 'Saldo awal absensi berhasil diperbarui.');
    }

    /**
     * Hapus catatan saldo awal absensi.
     */
    public function destroy(Request $request, SaldoAwalAbsensi $saldoAwalAbsensi): RedirectResponse
    {
        $this->pastikanSiswaBolehDiakses($request, (int) $saldoAwalAbsensi->siswa_id);

        $semesterId = $saldoAwalAbsensi->semester_id;
        $saldoAwalAbsensi->delete();

        $prefixRute = $this->tentukanPrefixRute($request);

        return redirect()
            ->route($prefixRute.'.saldo-awal.index', ['semester_id' => $semesterId])
            ->with('success', 'Saldo awal absensi berhasil dihapus.');
    }

    private function tentukanPrefixRute(Request $request): string
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($request->routeIs('wali-kelas.*') && $user->hasRole('wali_kelas')) {
            return 'wali-kelas';
        }

        return $user->hasRole('bk') ? 'bk' : 'wali-kelas';
    }

    /**
     * @return array<int, int>
     */
    private function kelasIdsWali(bool $isWaliKelas, ?int $guruId): array
    {
        if (! $isWaliKelas || $guruId === null) {
            return [];
        }

        return Kelas::query()
            ->where('wali_kelas_id', $guruId)
            ->where('aktif', true)
            ->pluck('id')
            ->all();
    }

    private function pastikanSiswaBolehDiakses(Request $request, int $siswaId): void
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        if ($user->hasRole('bk')) {
            return;
        }

        $kelasIds = $this->kelasIdsWali(true, $user->guru_id);
        $berhak = AnggotaKelas::query()
            ->where('siswa_id', $siswaId)
            ->where('aktif', true)
            ->whereIn('kelas_id', $kelasIds)
            ->exists();

        abort_unless($berhak, 403, 'Anda hanya berhak mengelola saldo awal siswa di kelas binaan Anda.');
    }
}
