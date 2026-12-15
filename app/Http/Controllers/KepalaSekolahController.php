<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\Pengampu;
use App\Models\Semester;
use App\Models\SuratPeringatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KepalaSekolahController extends Controller
{
    /**
     * Audit kepatuhan input absensi per guru & kelas ampu (tanpa indikator status online).
     */
    public function kepatuhan(Request $request): View
    {
        $daftarSemester = Semester::query()
            ->orderByDesc('tahun_ajaran')
            ->orderByDesc('semester')
            ->get();

        $semesterAktif = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));
        $semesterTerpilih = $daftarSemester->firstWhere('id', $semesterId) ?? $semesterAktif;

        $guruId = $request->integer('guru_id');
        $kelasId = $request->integer('kelas_id');

        $daftarPengampu = Pengampu::query()
            ->with(['guru', 'kelas', 'mapel'])
            ->withCount('pertemuan')
            ->withMax('pertemuan as tanggal_pertemuan_terakhir', 'tanggal')
            ->when($semesterId > 0, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($guruId > 0, fn ($q) => $q->where('guru_id', $guruId))
            ->when($kelasId > 0, fn ($q) => $q->where('kelas_id', $kelasId))
            ->where('aktif', true)
            ->orderBy('pertemuan_count')
            ->get();

        $daftarKelas = Kelas::query()
            ->when($semesterTerpilih !== null, fn ($q) => $q->where('tahun_ajaran', $semesterTerpilih->tahun_ajaran))
            ->where('aktif', true)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();

        $daftarGuru = Guru::query()
            ->where('aktif', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap']);

        return view('kepala-sekolah.kepatuhan', [
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterId,
            'semesterTerpilih' => $semesterTerpilih,
            'daftarPengampu' => $daftarPengampu,
            'daftarKelas' => $daftarKelas,
            'daftarGuru' => $daftarGuru,
            'guruId' => $guruId,
            'kelasId' => $kelasId,
        ]);
    }

    /**
     * Pemantauan dan persetujuan akhir Surat Peringatan (SP 2 / SP 3 / Musyawarah).
     */
    public function persetujuanSp(Request $request): View
    {
        $daftarTahunAjaran = Semester::query()
            ->select('tahun_ajaran')
            ->distinct()
            ->orderByDesc('tahun_ajaran')
            ->pluck('tahun_ajaran');

        $semesterAktif = Semester::query()->aktif()->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $tahunAjaran = $request->string('tahun_ajaran')->trim()->value()
            ?: ($semesterAktif?->tahun_ajaran ?? '');

        $tingkatSp = $request->integer('tingkat_sp');
        if (! in_array($tingkatSp, [1, 2, 3], true)) {
            $tingkatSp = 0;
        }

        $daftarSp = SuratPeringatan::query()
            ->with(['siswa', 'kelas', 'mapel', 'aturanSanksiPoin', 'pembuat', 'penyetuju'])
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->when(
                $tingkatSp > 0,
                fn ($q) => $q->where('tingkat_sp', $tingkatSp),
                fn ($q) => $q->whereIn('tingkat_sp', [2, 3]),
            )
            ->where('status', '<>', 'dibatalkan')
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('kepala-sekolah.persetujuan-sp', [
            'daftarTahunAjaran' => $daftarTahunAjaran,
            'tahunAjaran' => $tahunAjaran,
            'tingkatSp' => $tingkatSp,
            'daftarSp' => $daftarSp,
        ]);
    }

    /**
     * Simpan pengesahan dan catatan Kepala Sekolah pada dokumen Surat Peringatan tingkat lanjut.
     */
    public function simpanPersetujuanSp(Request $request, SuratPeringatan $suratPeringatan): RedirectResponse
    {
        if ((int) $suratPeringatan->tingkat_sp < 2) {
            return back()->with('error', 'SP 1 ditangani oleh Wali Kelas / Guru BK dan tidak memerlukan pengesahan Kepala Sekolah.');
        }

        $tervalidasi = $request->validate([
            'catatan_kepsek' => ['nullable', 'string', 'max:2000'],
        ]);

        $statusBaru = $suratPeringatan->status === 'menunggu_kepsek'
            ? 'diterbitkan'
            : $suratPeringatan->status;

        $suratPeringatan->update([
            'status' => $statusBaru,
            'disetujui_oleh' => $request->user()->id,
            'disetujui_pada' => now(),
            'catatan_kepsek' => $tervalidasi['catatan_kepsek'] ?? null,
        ]);

        LogAktivitas::catat(
            aksi: 'sah_sp_kepsek',
            modul: 'surat_peringatan',
            deskripsi: "Kepala Sekolah mengesahkan SP {$suratPeringatan->nomor_surat} beserta catatan pembinaan eksekutif.",
            tabelReferensi: 'surat_peringatan',
            referensiId: $suratPeringatan->id,
            dataBaru: [
                'status' => $statusBaru,
                'disetujui_oleh' => $request->user()->id,
                'catatan_kepsek' => $tervalidasi['catatan_kepsek'] ?? null,
            ],
            request: $request,
        );

        return back()->with('success', "Pengesahan Kepala Sekolah pada SP {$suratPeringatan->nomor_surat} berhasil disimpan.");
    }
}