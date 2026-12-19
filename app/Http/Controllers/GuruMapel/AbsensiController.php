<?php

namespace App\Http\Controllers\GuruMapel;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\LogAktivitas;
use App\Models\AnggotaKelas;
use App\Models\Pengampu;
use App\Models\Pertemuan;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    /**
     * Daftar kelas & mata pelajaran yang diampu guru pada semester aktif.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $semesterAktif = Semester::query()->aktif()->first();
        $daftarPengampu = collect();

        if ($user->guru_id !== null && $semesterAktif !== null) {
            $daftarPengampu = Pengampu::query()
                ->with(['kelas', 'mapel'])
                ->withCount('pertemuan')
                ->withMax('pertemuan', 'tanggal')
                ->where('guru_id', $user->guru_id)
                ->where('semester_id', $semesterAktif->id)
                ->where('aktif', true)
                ->orderBy('kelas_id')
                ->get()
                ->map(function (Pengampu $item): Pengampu {
                    $item->setAttribute(
                        'jumlah_siswa',
                        AnggotaKelas::query()
                            ->where('kelas_id', $item->kelas_id)
                            ->where('aktif', true)
                            ->count()
                    );

                    return $item;
                });
        }

        return view('guru-mapel.absensi.index', [
            'semesterAktif' => $semesterAktif,
            'daftarPengampu' => $daftarPengampu,
        ]);
    }

    /**
     * Riwayat pertemuan untuk satu penugasan pengampu.
     */
    public function riwayat(Pengampu $pengampu): View
    {
        Gate::authorize('manage', $pengampu);

        $pengampu->load(['kelas', 'mapel', 'semester']);

        $daftarPertemuan = Pertemuan::query()
            ->where('pengampu_id', $pengampu->id)
            ->withCount([
                'absensi as total_sakit' => fn ($q) => $q->where('status', 'S'),
                'absensi as total_izin' => fn ($q) => $q->where('status', 'I'),
                'absensi as total_alfa' => fn ($q) => $q->where('status', 'A'),
            ])
            ->orderByDesc('pertemuan_ke')
            ->paginate(15);

        return view('guru-mapel.absensi.riwayat', [
            'pengampu' => $pengampu,
            'daftarPertemuan' => $daftarPertemuan,
        ]);
    }

    /**
     * Form input pertemuan baru & absensi cepat satu tabel kelas.
     */
    public function create(Pengampu $pengampu): View
    {
        Gate::authorize('manage', $pengampu);

        $pengampu->load(['kelas', 'mapel', 'semester']);

        $pertemuanBerikutnya = ((int) Pertemuan::query()
            ->where('pengampu_id', $pengampu->id)
            ->max('pertemuan_ke')) + 1;

        $daftarSiswa = $this->ambilSiswaKelas($pengampu->kelas_id);

        return view('guru-mapel.absensi.form', [
            'pengampu' => $pengampu,
            'pertemuan' => null,
            'pertemuanBerikutnya' => $pertemuanBerikutnya,
            'daftarSiswa' => $daftarSiswa,
            'absensiTersimpan' => collect(),
        ]);
    }

    /**
     * Simpan pertemuan baru beserta absensi siswa (H, S, I, A).
     */
    public function store(Request $request, Pengampu $pengampu): RedirectResponse
    {
        Gate::authorize('manage', $pengampu);

        $validated = $this->validasiPertemuan($request, $pengampu);

        $pertemuan = DB::transaction(function () use ($validated, $pengampu, $request): Pertemuan {
            $pertemuan = Pertemuan::query()->create([
                'pengampu_id' => $pengampu->id,
                'pertemuan_ke' => $validated['pertemuan_ke'],
                'tanggal' => $validated['tanggal'],
                'jam_ke' => $validated['jam_ke'] ?? null,
                'materi' => $validated['materi'] ?? null,
                'diinput_oleh' => $request->user()->id,
            ]);

            $this->simpanDetailAbsensi($pertemuan, $validated['absensi'] ?? []);

            return $pertemuan;
        });

        LogAktivitas::catat(
            aksi: 'TAMBAH',
            modul: 'Absensi',
            deskripsi: "Mencatat pertemuan ke-{$pertemuan->pertemuan_ke} dan absensi siswa (pengampu ID {$pengampu->id}).",
            tabelReferensi: $pertemuan->getTable(),
            referensiId: $pertemuan->id,
            dataBaru: [
                'pengampu_id' => $pengampu->id,
                'pertemuan_ke' => $pertemuan->pertemuan_ke,
                'tanggal' => $validated['tanggal'],
                'jam_ke' => $validated['jam_ke'] ?? null,
                'jumlah_absensi' => count($validated['absensi'] ?? []),
            ],
            request: $request,
        );

        return redirect()
            ->route('guru-mapel.absensi.riwayat', $pengampu)
            ->with('success', 'Pertemuan ke-'.$validated['pertemuan_ke'].' dan absensi siswa berhasil disimpan.');
    }

    /**
     * Form edit pertemuan & absensi cepat satu tabel kelas.
     */
    public function edit(Pengampu $pengampu, Pertemuan $pertemuan): View
    {
        Gate::authorize('manage', $pengampu);
        abort_unless((int) $pertemuan->pengampu_id === (int) $pengampu->id, 404);

        $pengampu->load(['kelas', 'mapel', 'semester']);
        $daftarSiswa = $this->ambilSiswaKelas($pengampu->kelas_id);
        $absensiTersimpan = $pertemuan->absensi()->get()->keyBy('siswa_id');

        return view('guru-mapel.absensi.form', [
            'pengampu' => $pengampu,
            'pertemuan' => $pertemuan,
            'pertemuanBerikutnya' => $pertemuan->pertemuan_ke,
            'daftarSiswa' => $daftarSiswa,
            'absensiTersimpan' => $absensiTersimpan,
        ]);
    }

    /**
     * Perbarui data pertemuan dan absensi siswa.
     */
    public function update(Request $request, Pengampu $pengampu, Pertemuan $pertemuan): RedirectResponse
    {
        Gate::authorize('manage', $pengampu);
        abort_unless((int) $pertemuan->pengampu_id === (int) $pengampu->id, 404);

        $validated = $this->validasiPertemuan($request, $pengampu, $pertemuan);

        $dataLama = [
            'pertemuan_ke' => $pertemuan->pertemuan_ke,
            'tanggal' => $pertemuan->getRawOriginal('tanggal'),
            'jam_ke' => $pertemuan->jam_ke,
            'materi' => $pertemuan->materi,
            'jumlah_absensi' => $pertemuan->absensi()->count(),
        ];

        DB::transaction(function () use ($validated, $pertemuan): void {
            $pertemuan->update([
                'pertemuan_ke' => $validated['pertemuan_ke'],
                'tanggal' => $validated['tanggal'],
                'jam_ke' => $validated['jam_ke'] ?? null,
                'materi' => $validated['materi'] ?? null,
            ]);

            $this->simpanDetailAbsensi($pertemuan, $validated['absensi'] ?? []);
        });

        LogAktivitas::catat(
            aksi: 'UBAH',
            modul: 'Absensi',
            deskripsi: "Memperbarui pertemuan ke-{$validated['pertemuan_ke']} dan absensi siswa (pengampu ID {$pengampu->id}).",
            tabelReferensi: $pertemuan->getTable(),
            referensiId: $pertemuan->id,
            dataLama: $dataLama,
            dataBaru: [
                'pertemuan_ke' => $validated['pertemuan_ke'],
                'tanggal' => $validated['tanggal'],
                'jam_ke' => $validated['jam_ke'] ?? null,
                'materi' => $validated['materi'] ?? null,
                'jumlah_absensi' => count($validated['absensi'] ?? []),
            ],
            request: $request,
        );

        return redirect()
            ->route('guru-mapel.absensi.riwayat', $pengampu)
            ->with('success', 'Pertemuan ke-'.$validated['pertemuan_ke'].' dan absensi siswa berhasil diperbarui.');
    }

    /**
     * Hapus pertemuan beserta seluruh catatan absensi pada pertemuan tersebut.
     */
    public function destroy(Pengampu $pengampu, Pertemuan $pertemuan): RedirectResponse
    {
        Gate::authorize('manage', $pengampu);
        abort_unless((int) $pertemuan->pengampu_id === (int) $pengampu->id, 404);

        $pertemuanId = $pertemuan->id;
        $tabelRef = $pertemuan->getTable();
        $nomorPertemuan = $pertemuan->pertemuan_ke;
        $dataLama = [
            'pengampu_id' => $pengampu->id,
            'pertemuan_ke' => $pertemuan->pertemuan_ke,
            'tanggal' => $pertemuan->getRawOriginal('tanggal'),
            'jam_ke' => $pertemuan->jam_ke,
            'materi' => $pertemuan->materi,
            'jumlah_absensi' => $pertemuan->absensi()->count(),
        ];
        $pertemuan->delete();

        LogAktivitas::catat(
            aksi: 'HAPUS',
            modul: 'Absensi',
            deskripsi: "Menghapus pertemuan ke-{$nomorPertemuan} beserta absensinya (pengampu ID {$pengampu->id}).",
            tabelReferensi: $tabelRef,
            referensiId: $pertemuanId,
            dataLama: $dataLama,
            request: request(),
        );

        return redirect()
            ->route('guru-mapel.absensi.riwayat', $pengampu)
            ->with('success', 'Pertemuan ke-'.$nomorPertemuan.' berhasil dihapus.');
    }

    /**
     * Ambil daftar siswa aktif pada kelas diurutkan abjad A-Z.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\Siswa>
     */
    private function ambilSiswaKelas(int $kelasId)
    {
        return AnggotaKelas::query()
            ->with('siswa')
            ->where('kelas_id', $kelasId)
            ->where('aktif', true)
            ->get()
            ->pluck('siswa')
            ->filter()
            ->sortBy('nama_siswa', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * Validasi input pertemuan dan array status absensi siswa.
     *
     * @return array<string, mixed>
     */
    private function validasiPertemuan(Request $request, Pengampu $pengampu, ?Pertemuan $pertemuan = null): array
    {
        return $request->validate([
            'pertemuan_ke' => [
                'required',
                'integer',
                'min:1',
                'max:200',
                Rule::unique('pertemuan', 'pertemuan_ke')
                    ->where('pengampu_id', $pengampu->id)
                    ->ignore($pertemuan?->id),
            ],
            'tanggal' => ['required', 'date'],
            'jam_ke' => ['nullable', 'string', 'max:20'],
            'materi' => ['nullable', 'string', 'max:255'],
            'absensi' => ['nullable', 'array'],
            'absensi.*.status' => ['required', 'in:H,S,I,A'],
            'absensi.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'pertemuan_ke.unique' => 'Pertemuan ke- tersebut sudah tercatat pada kelas & mapel ini.',
        ]);
    }

    /**
     * Simpan hanya deviasi (S, I, A, T) ke tabel absensi; hapus baris jika dikembalikan ke H.
     *
     * @param  array<int|string, array{status?: string, keterangan?: string|null}>  $daftarAbsensi
     */
    private function simpanDetailAbsensi(Pertemuan $pertemuan, array $daftarAbsensi): void
    {
        foreach ($daftarAbsensi as $siswaId => $detail) {
            $status = $detail['status'] ?? 'H';
            $keterangan = isset($detail['keterangan']) ? trim((string) $detail['keterangan']) : null;

            if ($status === 'H') {
                Absensi::query()
                    ->where('pertemuan_id', $pertemuan->id)
                    ->where('siswa_id', (int) $siswaId)
                    ->delete();

                continue;
            }

            Absensi::query()->updateOrCreate(
                [
                    'pertemuan_id' => $pertemuan->id,
                    'siswa_id' => (int) $siswaId,
                ],
                [
                    'status' => $status,
                    'keterangan' => $keterangan !== '' ? $keterangan : null,
                ]
            );
        }
    }
}
