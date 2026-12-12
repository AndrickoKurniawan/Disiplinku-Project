<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\AturanSp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AturanSpController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Aturan SP Alfa';

    public function create(): View
    {
        $berikutnya = ((int) AturanSp::query()->max('tingkat_sp')) + 1;

        return view('admin.aturan-sanksi.sp-form', ['aturan' => new AturanSp(['aktif' => true, 'tingkat_sp' => $berikutnya])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $aturan = AturanSp::query()->create($this->validasi($request));

        $this->catat('TAMBAH', self::MODUL, "Menambah aturan {$aturan->nama_sp} (batas {$aturan->batas_alfa} alfa).", $aturan, null, $aturan->toArray());

        return redirect()->route('admin.aturan-sanksi.index')->with('success', "Aturan {$aturan->nama_sp} berhasil ditambahkan.");
    }

    public function edit(AturanSp $aturanSp): View
    {
        return view('admin.aturan-sanksi.sp-form', ['aturan' => $aturanSp]);
    }

    public function update(Request $request, AturanSp $aturanSp): RedirectResponse
    {
        $lama = $aturanSp->toArray();
        $aturanSp->update($this->validasi($request, $aturanSp));

        $this->catat('UBAH', self::MODUL, "Mengubah aturan {$aturanSp->nama_sp} (batas {$aturanSp->batas_alfa} alfa).", $aturanSp, $lama, $aturanSp->fresh()->toArray());

        return redirect()->route('admin.aturan-sanksi.index')->with('success', 'Aturan SP berhasil diperbarui.');
    }

    public function destroy(AturanSp $aturanSp): RedirectResponse
    {
        return $this->hapusAman($aturanSp, self::MODUL, "Aturan {$aturanSp->nama_sp}", 'admin.aturan-sanksi.index', $aturanSp->toArray());
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?AturanSp $aturan = null): array
    {
        $data = $request->validate([
            'tingkat_sp' => ['required', 'integer', 'between:1,9', Rule::unique('aturan_sp', 'tingkat_sp')->ignore($aturan?->getKey())],
            'nama_sp' => ['required', 'string', 'max:60'],
            'batas_alfa' => ['required', 'integer', 'between:1,100'],
            'tindakan' => ['nullable', 'string', 'max:2000'],
        ], [
            'tingkat_sp.unique' => 'Tingkat SP tersebut sudah ada.',
        ]);

        $data['perlu_panggilan_ortu'] = $request->boolean('perlu_panggilan_ortu');
        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }
}
