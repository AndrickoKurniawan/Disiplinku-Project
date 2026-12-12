<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\JenisPelanggaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JenisPelanggaranController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Jenis Pelanggaran';

    private const KRITERIA = ['ringan' => 'Ringan', 'sedang' => 'Sedang', 'berat' => 'Berat', 'do' => 'DO (Dikeluarkan)'];

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $kriteria = $request->query('kriteria');
        $status = $request->query('status');

        $daftarPasal = JenisPelanggaran::query()
            ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari): void {
                $sub->where('kode', 'like', "%{$cari}%")->orWhere('nama_jenis', 'like', "%{$cari}%");
            }))
            ->when(array_key_exists((string) $kriteria, self::KRITERIA), fn ($q) => $q->where('kriteria', $kriteria))
            ->when(in_array($status, ['1', '0'], true), fn ($q) => $q->where('aktif', $status === '1'))
            ->orderBy('kode')
            ->paginate(40)
            ->withQueryString();

        return view('admin.jenis-pelanggaran.index', [
            'daftarPasal' => $daftarPasal,
            'cari' => $cari,
            'kriteria' => $kriteria,
            'status' => $status,
            'opsiKriteria' => self::KRITERIA,
            'totalAktif' => JenisPelanggaran::query()->where('aktif', true)->count(),
            'totalSemua' => JenisPelanggaran::query()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.jenis-pelanggaran.form', [
            'pasal' => new JenisPelanggaran(['aktif' => true]),
            'opsiKriteria' => self::KRITERIA,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pasal = JenisPelanggaran::query()->create($this->validasi($request));

        $this->catat('TAMBAH', self::MODUL, "Menambah pasal {$pasal->kode} - {$pasal->nama_jenis}.", $pasal, null, $pasal->toArray());

        return redirect()->route('admin.jenis-pelanggaran.index')->with('success', "Pasal {$pasal->kode} berhasil ditambahkan.");
    }

    public function edit(JenisPelanggaran $jenisPelanggaran): View
    {
        return view('admin.jenis-pelanggaran.form', [
            'pasal' => $jenisPelanggaran,
            'opsiKriteria' => self::KRITERIA,
        ]);
    }

    public function update(Request $request, JenisPelanggaran $jenisPelanggaran): RedirectResponse
    {
        $lama = $jenisPelanggaran->toArray();
        $jenisPelanggaran->update($this->validasi($request, $jenisPelanggaran));

        $this->catat('UBAH', self::MODUL, "Mengubah pasal {$jenisPelanggaran->kode}.", $jenisPelanggaran, $lama, $jenisPelanggaran->fresh()->toArray());

        return redirect()->route('admin.jenis-pelanggaran.index')->with('success', "Pasal {$jenisPelanggaran->kode} berhasil diperbarui.");
    }

    public function toggle(JenisPelanggaran $jenisPelanggaran): RedirectResponse
    {
        $lama = ['aktif' => (bool) $jenisPelanggaran->aktif];
        $jenisPelanggaran->update(['aktif' => ! $jenisPelanggaran->aktif]);

        $status = $jenisPelanggaran->aktif ? 'mengaktifkan' : 'menonaktifkan';
        $this->catat('TOGGLE_AKTIF', self::MODUL, ucfirst($status)." pasal {$jenisPelanggaran->kode}.", $jenisPelanggaran, $lama, ['aktif' => (bool) $jenisPelanggaran->aktif]);

        return back()->with('success', "Pasal {$jenisPelanggaran->kode} berhasil ".($jenisPelanggaran->aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(JenisPelanggaran $jenisPelanggaran): RedirectResponse
    {
        return $this->hapusAman($jenisPelanggaran, self::MODUL, "Pasal {$jenisPelanggaran->kode}", 'admin.jenis-pelanggaran.index', $jenisPelanggaran->toArray());
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?JenisPelanggaran $pasal = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:10', 'regex:/^P\d{2,3}$/', Rule::unique('jenis_pelanggaran', 'kode')->ignore($pasal?->getKey())],
            'nama_jenis' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'kriteria' => ['required', Rule::in(array_keys(self::KRITERIA))],
            'bobot_poin' => ['required', 'integer', 'between:0,500'],
            'hukuman_tambahan' => ['nullable', 'string', 'max:2000'],
        ], [
            'kode.regex' => 'Kode pasal harus berformat P diikuti angka, contoh P01.',
        ]);

        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }
}
