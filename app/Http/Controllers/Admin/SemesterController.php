<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SemesterController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Master Semester';

    public function index(): View
    {
        $daftarSemester = Semester::query()
            ->orderByDesc('tahun_ajaran')
            ->orderByDesc('semester')
            ->paginate(15);

        return view('admin.semester.index', compact('daftarSemester'));
    }

    public function create(): View
    {
        return view('admin.semester.form', ['semester' => new Semester(['aktif' => false])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $semester = Semester::query()->create($this->susunData($data));

        if ($request->boolean('aktifkan')) {
            $this->aktifkan($semester);
        }

        $this->catat('TAMBAH', self::MODUL, "Menambah semester {$semester->nama_semester}.", $semester, null, $semester->fresh()->toArray());

        return redirect()->route('admin.semester.index')->with('success', "Semester {$semester->nama_semester} berhasil ditambahkan.");
    }

    public function edit(Semester $semester): View
    {
        return view('admin.semester.form', compact('semester'));
    }

    public function update(Request $request, Semester $semester): RedirectResponse
    {
        $data = $this->validasi($request, $semester);
        $lama = $semester->toArray();

        $semester->update($this->susunData($data));

        $this->catat('UBAH', self::MODUL, "Mengubah semester {$semester->nama_semester}.", $semester, $lama, $semester->fresh()->toArray());

        return redirect()->route('admin.semester.index')->with('success', 'Data semester berhasil diperbarui.');
    }

    public function aktifkanSemester(Semester $semester): RedirectResponse
    {
        $sebelumnya = Semester::query()->where('aktif', true)->first();

        $this->aktifkan($semester);

        $this->catat(
            'AKTIFKAN_SEMESTER',
            self::MODUL,
            "Mengaktifkan semester {$semester->nama_semester}.",
            $semester,
            ['semester_aktif_sebelumnya' => $sebelumnya?->nama_semester],
            ['semester_aktif' => $semester->nama_semester],
        );

        return redirect()->route('admin.semester.index')->with('success', "Semester {$semester->nama_semester} kini menjadi semester aktif.");
    }

    public function destroy(Semester $semester): RedirectResponse
    {
        if ($semester->aktif) {
            return redirect()->route('admin.semester.index')->with('error', 'Semester aktif tidak dapat dihapus. Aktifkan semester lain terlebih dahulu.');
        }

        return $this->hapusAman($semester, self::MODUL, "Semester {$semester->nama_semester}", 'admin.semester.index', $semester->toArray());
    }

    /**
     * Hanya satu semester yang boleh berstatus aktif.
     */
    private function aktifkan(Semester $semester): void
    {
        DB::transaction(function () use ($semester): void {
            Semester::query()->where('aktif', true)->update(['aktif' => false]);
            Semester::query()->whereKey($semester->getKey())->update(['aktif' => true]);
        });

        $semester->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?Semester $semester = null): array
    {
        return $request->validate([
            'tahun_ajaran' => [
                'required',
                'regex:/^\d{4}\/\d{4}$/',
                function (string $atribut, mixed $nilai, \Closure $gagal): void {
                    [$awal, $akhir] = explode('/', (string) $nilai) + [1 => '0'];
                    if ((int) $akhir !== (int) $awal + 1) {
                        $gagal('Tahun ajaran harus berurutan, contoh 2026/2027.');
                    }
                },
            ],
            'semester' => [
                'required',
                Rule::in(['ganjil', 'genap']),
                Rule::unique('semester', 'semester')
                    ->where(fn ($q) => $q->where('tahun_ajaran', $request->input('tahun_ajaran')))
                    ->ignore($semester?->getKey()),
            ],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
        ], [
            'semester.unique' => 'Semester tersebut sudah terdaftar pada tahun ajaran yang sama.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function susunData(array $data): array
    {
        $data['nama_semester'] = $data['tahun_ajaran'].' '.ucfirst($data['semester']);

        return $data;
    }
}
