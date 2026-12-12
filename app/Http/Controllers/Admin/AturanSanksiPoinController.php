<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\AturanSanksiPoin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AturanSanksiPoinController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Aturan Sanksi Poin';

    private const PENANGGUNG_JAWAB = ['wali_kelas' => 'Wali Kelas', 'bk' => 'Guru BK', 'kepala_sekolah' => 'Kepala Sekolah'];

    public function create(): View
    {
        $berikutnya = ((int) AturanSanksiPoin::query()->max('jenjang')) + 1;

        return view('admin.aturan-sanksi.poin-form', [
            'aturan' => new AturanSanksiPoin(['aktif' => true, 'jenjang' => $berikutnya, 'penanggung_jawab' => 'bk', 'durasi_skorsing_hari' => 0]),
            'opsiPenanggungJawab' => self::PENANGGUNG_JAWAB,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $aturan = AturanSanksiPoin::query()->create($this->validasi($request));

        $this->catat('TAMBAH', self::MODUL, "Menambah jenjang sanksi {$aturan->batas_poin} poin ({$aturan->nama_sanksi}).", $aturan, null, $aturan->toArray());

        return redirect()->route('admin.aturan-sanksi.index')->with('success', 'Jenjang sanksi poin berhasil ditambahkan.');
    }

    public function edit(AturanSanksiPoin $aturanSanksiPoin): View
    {
        return view('admin.aturan-sanksi.poin-form', [
            'aturan' => $aturanSanksiPoin,
            'opsiPenanggungJawab' => self::PENANGGUNG_JAWAB,
        ]);
    }

    public function update(Request $request, AturanSanksiPoin $aturanSanksiPoin): RedirectResponse
    {
        $lama = $aturanSanksiPoin->toArray();
        $aturanSanksiPoin->update($this->validasi($request, $aturanSanksiPoin));

        $this->catat('UBAH', self::MODUL, "Mengubah jenjang sanksi {$aturanSanksiPoin->batas_poin} poin.", $aturanSanksiPoin, $lama, $aturanSanksiPoin->fresh()->toArray());

        return redirect()->route('admin.aturan-sanksi.index')->with('success', 'Jenjang sanksi poin berhasil diperbarui.');
    }

    public function destroy(AturanSanksiPoin $aturanSanksiPoin): RedirectResponse
    {
        return $this->hapusAman($aturanSanksiPoin, self::MODUL, "Jenjang sanksi {$aturanSanksiPoin->batas_poin} poin", 'admin.aturan-sanksi.index', $aturanSanksiPoin->toArray());
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?AturanSanksiPoin $aturan = null): array
    {
        $data = $request->validate([
            'jenjang' => ['required', 'integer', 'between:1,9', Rule::unique('aturan_sanksi_poin', 'jenjang')->ignore($aturan?->getKey())],
            'nama_sanksi' => ['required', 'string', 'max:120'],
            'batas_poin' => ['required', 'integer', 'between:1,1000', Rule::unique('aturan_sanksi_poin', 'batas_poin')->ignore($aturan?->getKey())],
            'tingkat_sp' => ['nullable', 'integer', 'between:1,9'],
            'penanggung_jawab' => ['required', Rule::in(array_keys(self::PENANGGUNG_JAWAB))],
            'durasi_skorsing_hari' => ['required', 'integer', 'between:0,60'],
            'tindakan' => ['required', 'string', 'max:2000'],
        ], [
            'jenjang.unique' => 'Nomor jenjang tersebut sudah digunakan.',
            'batas_poin.unique' => 'Batas poin tersebut sudah digunakan jenjang lain.',
        ]);

        foreach (['perlu_panggilan_ortu', 'perlu_perjanjian', 'perlu_materai', 'perlu_persetujuan_kepsek', 'aktif'] as $kolom) {
            $data[$kolom] = $request->boolean($kolom);
        }

        $data['tingkat_sp'] = $data['tingkat_sp'] ?? null;

        return $data;
    }
}
