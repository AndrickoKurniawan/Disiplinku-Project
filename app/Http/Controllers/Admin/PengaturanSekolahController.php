<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\PengaturanSekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaturanSekolahController extends Controller
{
    use BantuanAdmin;

    private const MODUL = 'Pengaturan Sekolah';

    public function index(): View
    {
        $pengaturan = PengaturanSekolah::query()->first() ?? new PengaturanSekolah;

        return view('admin.pengaturan.index', compact('pengaturan'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_sekolah' => ['required', 'string', 'max:150'],
            'npsn' => ['required', 'string', 'max:20'],
            'nss' => ['nullable', 'string', 'max:30'],
            'nis' => ['nullable', 'string', 'max:30'],
            'jenjang' => ['required', 'string', 'max:20'],
            'alamat_sekolah' => ['required', 'string', 'max:255'],
            'kelurahan_kampung' => ['required', 'string', 'max:100'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kabupaten_kota' => ['required', 'string', 'max:100'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'faksimile' => ['nullable', 'string', 'max:30'],
            'email_sekolah' => ['nullable', 'email', 'max:120'],
            'website' => ['nullable', 'string', 'max:150'],
            'nama_instansi_induk' => ['required', 'string', 'max:180'],
            'nama_dinas' => ['nullable', 'string', 'max:180'],
            'nama_kepala_sekolah' => ['nullable', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:30'],
            'kota_surat' => ['required', 'string', 'max:100'],
            'kode_surat' => ['required', 'string', 'max:30'],
            'kode_klasifikasi_surat' => ['required', 'string', 'max:30'],
            'batas_hadir_min_persen' => ['required', 'integer', 'between:1,100'],
            'poin_maksimal_tahunan' => ['required', 'integer', 'between:1,1000'],
        ]);

        $pengaturan = PengaturanSekolah::query()->first();
        $lama = $pengaturan?->toArray();

        if ($pengaturan === null) {
            $pengaturan = PengaturanSekolah::query()->create($data);
        } else {
            $pengaturan->update($data);
        }

        $this->catat('UBAH', self::MODUL, 'Memperbarui pengaturan identitas dan parameter sekolah.', $pengaturan, $lama, $pengaturan->fresh()->toArray());

        return redirect()->route('admin.pengaturan.index')->with('success', 'Pengaturan sekolah berhasil disimpan.');
    }
}
