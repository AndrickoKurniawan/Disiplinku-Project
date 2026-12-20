<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BantuanAdmin;
use App\Http\Controllers\Controller;
use App\Models\PengaturanSekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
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
        $validated = $request->validate([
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
            'logo_kiri' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'logo_kanan' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'hapus_logo_kiri' => ['nullable', 'boolean'],
            'hapus_logo_kanan' => ['nullable', 'boolean'],
        ], [
            'logo_kiri.image' => 'Logo kiri harus berupa file gambar.',
            'logo_kiri.mimes' => 'Logo kiri harus berformat PNG, JPG, JPEG, atau WEBP.',
            'logo_kiri.max' => 'Ukuran logo kiri maksimal 5 MB.',
            'logo_kanan.image' => 'Logo kanan harus berupa file gambar.',
            'logo_kanan.mimes' => 'Logo kanan harus berformat PNG, JPG, JPEG, atau WEBP.',
            'logo_kanan.max' => 'Ukuran logo kanan maksimal 5 MB.',
        ]);

        $data = Arr::except($validated, ['logo_kiri', 'logo_kanan', 'hapus_logo_kiri', 'hapus_logo_kanan']);

        $pengaturan = PengaturanSekolah::query()->first();
        $lama = $pengaturan?->toArray();

        $logoKiriLama = $pengaturan?->logo_kabupaten_path;
        $logoKananLama = $pengaturan?->logo_sekolah_path;

        if ($request->hasFile('logo_kiri')) {
            $data['logo_kabupaten_path'] = $this->simpanLogoKop($request->file('logo_kiri'), 'logo-kiri');
            $this->hapusFileUploadLama($logoKiriLama);
        } elseif ($request->boolean('hapus_logo_kiri')) {
            $this->hapusFileUploadLama($logoKiriLama);
            $data['logo_kabupaten_path'] = null;
        }

        if ($request->hasFile('logo_kanan')) {
            $data['logo_sekolah_path'] = $this->simpanLogoKop($request->file('logo_kanan'), 'logo-kanan');
            $this->hapusFileUploadLama($logoKananLama);
        } elseif ($request->boolean('hapus_logo_kanan')) {
            $this->hapusFileUploadLama($logoKananLama);
            $data['logo_sekolah_path'] = null;
        }

        if ($pengaturan === null) {
            $pengaturan = PengaturanSekolah::query()->create($data);
        } else {
            $pengaturan->update($data);
        }

        $this->catat('UBAH', self::MODUL, 'Memperbarui pengaturan identitas, logo kop surat, dan parameter sekolah.', $pengaturan, $lama, $pengaturan->fresh()->toArray());

        return redirect()->route('admin.pengaturan.index')->with('success', 'Pengaturan sekolah berhasil disimpan.');
    }

    private function simpanLogoKop(UploadedFile $file, string $prefix): string
    {
        $folderRelatif = 'uploads/kop';
        $folderTujuan = public_path($folderRelatif);
        File::ensureDirectoryExists($folderTujuan);

        $ekstensi = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $namaFile = $prefix . '-' . now()->format('YmdHis') . '-' . Str::lower(Str::random(6)) . '.' . $ekstensi;
        $file->move($folderTujuan, $namaFile);

        return $folderRelatif . '/' . $namaFile;
    }

    private function hapusFileUploadLama(?string $path): void
    {
        if (! is_string($path) || ! str_starts_with($path, 'uploads/kop/')) {
            return;
        }

        $fullPath = public_path($path);
        if (File::isFile($fullPath)) {
            File::delete($fullPath);
        }
    }
}