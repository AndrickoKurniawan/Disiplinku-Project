<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Pengampu;
use App\Models\Semester;
use App\Models\SuratPeringatan;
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
     * Daftar Surat Peringatan (SP 1, SP 2, SP 3) terbit untuk pemantauan Kepala Sekolah (read-only).
     */
    public function daftarSp(Request $request): View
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
            ->with(['siswa', 'kelas', 'mapel', 'aturanSanksiPoin', 'pembuat'])
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->when($tingkatSp > 0, fn ($q) => $q->where('tingkat_sp', $tingkatSp))
            ->where('status', '<>', 'dibatalkan')
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('kepala-sekolah.daftar-sp', [
            'daftarTahunAjaran' => $daftarTahunAjaran,
            'tahunAjaran' => $tahunAjaran,
            'tingkatSp' => $tingkatSp,
            'daftarSp' => $daftarSp,
        ]);
    }
}
