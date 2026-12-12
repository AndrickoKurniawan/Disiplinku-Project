<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelasController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Master Kelas';

    public function index(Request $request): View
    {
        $tahunAjaran = $request->query('tahun_ajaran', $this->semesterAktif()?->tahun_ajaran);

        $daftarKelas = Kelas::query()
            ->with('waliKelas:id,nama_lengkap')
            ->withCount('anggotaKelas')
            ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->paginate(20)
            ->withQueryString();

        return view('admin.kelas.index', [
            'daftarKelas' => $daftarKelas,
            'tahunAjaran' => $tahunAjaran,
            'opsiTahun' => $this->opsiTahun(),
        ]);
    }

    public function create(): View
    {
        $kelas = new Kelas(['aktif' => true, 'tahun_ajaran' => $this->semesterAktif()?->tahun_ajaran]);

        return view('admin.kelas.form', $this->dataForm($kelas));
    }

    public function store(Request $request): RedirectResponse
    {
        $kelas = Kelas::query()->create($this->validasi($request));

        $this->catat('TAMBAH', self::MODUL, "Menambah kelas {$kelas->nama_kelas} ({$kelas->tahun_ajaran}).", $kelas, null, $kelas->toArray());

        return redirect()->route('admin.kelas.index', ['tahun_ajaran' => $kelas->tahun_ajaran])->with('success', "Kelas {$kelas->nama_kelas} berhasil ditambahkan.");
    }

    public function edit(Kelas $kelas): View
    {
        return view('admin.kelas.form', $this->dataForm($kelas));
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $lama = $kelas->toArray();
        $kelas->update($this->validasi($request, $kelas));

        $this->catat('UBAH', self::MODUL, "Mengubah kelas {$kelas->nama_kelas} ({$kelas->tahun_ajaran}).", $kelas, $lama, $kelas->fresh()->toArray());

        return redirect()->route('admin.kelas.index', ['tahun_ajaran' => $kelas->tahun_ajaran])->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        if ($kelas->anggotaKelas()->exists() || $kelas->pengampu()->exists()) {
            return redirect()->route('admin.kelas.index')->with('error', 'Kelas masih memiliki anggota atau penugasan pengampu. Kosongkan terlebih dahulu atau nonaktifkan kelas.');
        }

        return $this->hapusAman($kelas, self::MODUL, "Kelas {$kelas->nama_kelas} ({$kelas->tahun_ajaran})", 'admin.kelas.index', $kelas->toArray());
    }

    /**
     * @return array<int|string, string>
     */
    private function opsiTahun(): array
    {
        $tahun = Kelas::query()->select('tahun_ajaran')->distinct()->pluck('tahun_ajaran')
            ->merge($this->daftarTahunAjaran())->unique()->sortDesc()->values();

        return $tahun->combine($tahun)->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Kelas $kelas): array
    {
        return [
            'kelas' => $kelas,
            'opsiTahun' => $this->opsiTahun(),
            'opsiGuru' => Guru::query()->where('aktif', true)->orderBy('nama_lengkap')->pluck('nama_lengkap', 'id')->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?Kelas $kelas = null): array
    {
        $data = $request->validate([
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'tingkat' => ['required', 'integer', 'between:7,9'],
            'nama_kelas' => [
                'required', 'string', 'max:30',
                Rule::unique('kelas', 'nama_kelas')
                    ->where(fn ($q) => $q->where('tahun_ajaran', $request->input('tahun_ajaran')))
                    ->ignore($kelas?->getKey()),
            ],
            'wali_kelas_id' => ['nullable', 'integer', 'exists:guru,id'],
        ], [
            'nama_kelas.unique' => 'Nama kelas tersebut sudah ada pada tahun ajaran yang sama.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        $data['aktif'] = $request->boolean('aktif');
        $data['wali_kelas_id'] = $data['wali_kelas_id'] ?? null;

        return $data;
    }
}
