<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\Mapel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MapelController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Master Mapel';

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));

        $daftarMapel = Mapel::query()
            ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari): void {
                $sub->where('nama_mapel', 'like', "%{$cari}%")->orWhere('kode_mapel', 'like', "%{$cari}%");
            }))
            ->orderBy('nama_mapel')
            ->paginate(20)
            ->withQueryString();

        return view('admin.mapel.index', compact('daftarMapel', 'cari'));
    }

    public function create(): View
    {
        return view('admin.mapel.form', ['mapel' => new Mapel(['aktif' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mapel = Mapel::query()->create($this->validasi($request));

        $this->catat('TAMBAH', self::MODUL, "Menambah mapel {$mapel->nama_mapel}.", $mapel, null, $mapel->toArray());

        return redirect()->route('admin.mapel.index')->with('success', "Mata pelajaran {$mapel->nama_mapel} berhasil ditambahkan.");
    }

    public function edit(Mapel $mapel): View
    {
        return view('admin.mapel.form', compact('mapel'));
    }

    public function update(Request $request, Mapel $mapel): RedirectResponse
    {
        $lama = $mapel->toArray();
        $mapel->update($this->validasi($request, $mapel));

        $this->catat('UBAH', self::MODUL, "Mengubah mapel {$mapel->nama_mapel}.", $mapel, $lama, $mapel->fresh()->toArray());

        return redirect()->route('admin.mapel.index')->with('success', 'Data mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Mapel $mapel): RedirectResponse
    {
        return $this->hapusAman($mapel, self::MODUL, "Mata pelajaran {$mapel->nama_mapel}", 'admin.mapel.index', $mapel->toArray());
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?Mapel $mapel = null): array
    {
        $data = $request->validate([
            'kode_mapel' => ['required', 'string', 'max:20', Rule::unique('mapel', 'kode_mapel')->ignore($mapel?->getKey())],
            'nama_mapel' => ['required', 'string', 'max:120'],
            'kelompok' => ['nullable', 'string', 'max:50'],
            'kkm' => ['nullable', 'integer', 'between:0,100'],
        ]);

        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }
}
