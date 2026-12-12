<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\Import\SiswaImportService;
use App\Services\Import\TemplateExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SiswaController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Master Siswa';

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $kelasId = $request->query('kelas_id');
        $tahunAjaran = $this->semesterAktif()?->tahun_ajaran;

        $daftarSiswa = Siswa::query()
            ->with(['anggotaKelas' => fn ($q) => $q->when($tahunAjaran, fn ($s) => $s->where('tahun_ajaran', $tahunAjaran))->with('kelas:id,nama_kelas')])
            ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari): void {
                $sub->where('nama_siswa', 'like', "%{$cari}%")
                    ->orWhere('nis', 'like', "%{$cari}%")
                    ->orWhere('nisn', 'like', "%{$cari}%");
            }))
            ->when(in_array($status, ['aktif', 'pindah', 'lulus', 'keluar'], true), fn ($q) => $q->where('status_siswa', $status))
            ->when($kelasId, fn ($q) => $q->whereHas('anggotaKelas', fn ($a) => $a->where('kelas_id', $kelasId)))
            ->orderBy('nama_siswa')
            ->paginate(20)
            ->withQueryString();

        return view('admin.siswa.index', [
            'daftarSiswa' => $daftarSiswa,
            'cari' => $cari,
            'status' => $status,
            'kelasId' => $kelasId,
            'tahunAjaran' => $tahunAjaran,
            'opsiKelas' => $this->opsiKelas($tahunAjaran),
        ]);
    }

    public function create(): View
    {
        return view('admin.siswa.form', ['siswa' => new Siswa(['status_siswa' => 'aktif'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $siswa = Siswa::query()->create($this->validasi($request));

        $this->catat('TAMBAH', self::MODUL, "Menambah siswa {$siswa->nama_siswa} (NIS {$siswa->nis}).", $siswa, null, $siswa->toArray());

        return redirect()->route('admin.siswa.index')->with('success', "Data siswa {$siswa->nama_siswa} berhasil ditambahkan.");
    }

    public function edit(Siswa $siswa): View
    {
        return view('admin.siswa.form', compact('siswa'));
    }

    public function update(Request $request, Siswa $siswa): RedirectResponse
    {
        $lama = $siswa->toArray();
        $siswa->update($this->validasi($request, $siswa));

        $this->catat('UBAH', self::MODUL, "Mengubah data siswa {$siswa->nama_siswa} (NIS {$siswa->nis}).", $siswa, $lama, $siswa->fresh()->toArray());

        return redirect()->route('admin.siswa.index')->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        return $this->hapusAman($siswa, self::MODUL, "Data siswa {$siswa->nama_siswa}", 'admin.siswa.index', $siswa->toArray());
    }

    public function formImpor(): View
    {
        $tahunAktif = $this->semesterAktif()?->tahun_ajaran;

        return view('admin.siswa.import', [
            'opsiKelas' => $this->opsiKelas(null),
            'tahunAktif' => $tahunAktif,
            'kolom' => TemplateExcelService::KOLOM_SISWA,
        ]);
    }

    public function impor(Request $request, SiswaImportService $layanan): RedirectResponse
    {
        $request->validate([
            'berkas' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
        ], [
            'berkas.mimes' => 'Berkas harus berformat .xlsx atau .xls.',
            'berkas.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $kelas = $request->filled('kelas_id') ? Kelas::query()->find($request->integer('kelas_id')) : null;

        try {
            $laporan = $layanan->impor($request->file('berkas')->getRealPath(), $kelas);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Berkas tidak dapat dibaca. Pastikan berkas adalah Excel yang valid dan tidak rusak.');
        }

        $this->catat(
            'IMPOR_SISWA',
            self::MODUL,
            "Impor Excel data siswa: {$laporan['berhasil']} berhasil, {$laporan['gagal']} gagal dari {$laporan['total']} baris"
                .($kelas ? " (ditempatkan ke kelas {$kelas->nama_kelas} {$kelas->tahun_ajaran})." : '.'),
            null,
            null,
            [
                'berkas' => $request->file('berkas')->getClientOriginalName(),
                'total' => $laporan['total'],
                'berhasil' => $laporan['berhasil'],
                'gagal' => $laporan['gagal'],
                'kelas_id' => $kelas?->id,
            ],
        );

        return redirect()->route('admin.siswa.import')
            ->with($laporan['berhasil'] > 0 ? 'success' : 'warning', "Impor selesai: {$laporan['berhasil']} baris berhasil, {$laporan['gagal']} baris gagal.")
            ->with('laporan_import', $laporan);
    }

    public function unduhTemplate(TemplateExcelService $layanan): StreamedResponse
    {
        return $layanan->unduhTemplateSiswa();
    }

    /**
     * @return array<int, string>
     */
    private function opsiKelas(?string $tahunAjaran): array
    {
        return Kelas::query()
            ->when($tahunAjaran, fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->orderByDesc('tahun_ajaran')->orderBy('tingkat')->orderBy('nama_kelas')
            ->get()
            ->mapWithKeys(fn (Kelas $k) => [$k->id => "{$k->nama_kelas} ({$k->tahun_ajaran})"])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?Siswa $siswa = null): array
    {
        return $request->validate([
            'nis' => ['required', 'string', 'max:30', Rule::unique('siswa', 'nis')->ignore($siswa?->getKey())],
            'nisn' => ['nullable', 'string', 'max:20', Rule::unique('siswa', 'nisn')->ignore($siswa?->getKey())],
            'nama_siswa' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'nama_ortu' => ['nullable', 'string', 'max:150'],
            'hubungan_wali' => ['nullable', 'string', 'max:50'],
            'no_hp_ortu' => ['nullable', 'string', 'max:25'],
            'pekerjaan_ortu' => ['nullable', 'string', 'max:100'],
            'status_siswa' => ['required', Rule::in(['aktif', 'pindah', 'lulus', 'keluar'])],
        ], [
            'nis.unique' => 'NIS sudah digunakan siswa lain.',
            'nisn.unique' => 'NISN sudah digunakan siswa lain.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
        ]);
    }
}
