<?php

namespace App\Http\Controllers\GuruMapel;

use App\Http\Controllers\Controller;
use App\Models\Pengampu;
use App\Models\PengaturanSekolah;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RekapAbsensiController extends Controller
{
    /**
     * Halaman Rekap Kehadiran per Mapel menggunakan SQL view v_rekap_mapel_semester.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $daftarSemester = Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
        $semesterAktif = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));

        $daftarPengampu = $this->ambilPengampuGuru($user->guru_id, $semesterId);
        $pengampuId = (int) ($request->integer('pengampu_id') ?: ($daftarPengampu->first()?->id ?? 0));

        if ($pengampuId > 0 && ! $daftarPengampu->contains('id', $pengampuId)) {
            $pengampuId = (int) ($daftarPengampu->first()?->id ?? 0);
        }

        $pengampuTerpilih = $daftarPengampu->firstWhere('id', $pengampuId);
        $batasHadirMin = PengaturanSekolah::query()->value('batas_hadir_min_persen') ?? 75;

        $rekapSiswa = collect();
        if ($pengampuTerpilih !== null) {
            $rekapSiswa = DB::table('v_rekap_mapel_semester')
                ->where('pengampu_id', $pengampuTerpilih->id)
                ->orderBy('nama_siswa')
                ->get();
        }

        return view('guru-mapel.rekap.index', [
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterId,
            'daftarPengampu' => $daftarPengampu,
            'pengampuId' => $pengampuId,
            'pengampuTerpilih' => $pengampuTerpilih,
            'batasHadirMin' => (int) $batasHadirMin,
            'rekapSiswa' => $rekapSiswa,
        ]);
    }

    /**
     * Halaman Matriks Bulanan per Mapel menggunakan SQL view v_rekap_bulanan_mapel.
     */
    public function matriksBulanan(Request $request): View
    {
        $user = $request->user();
        $daftarSemester = Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
        $semesterAktif = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));
        $semesterTerpilih = $daftarSemester->firstWhere('id', $semesterId);

        $daftarPengampu = $this->ambilPengampuGuru($user->guru_id, $semesterId);
        $pengampuId = (int) ($request->integer('pengampu_id') ?: ($daftarPengampu->first()?->id ?? 0));

        if ($pengampuId > 0 && ! $daftarPengampu->contains('id', $pengampuId)) {
            $pengampuId = (int) ($daftarPengampu->first()?->id ?? 0);
        }

        $pengampuTerpilih = $daftarPengampu->firstWhere('id', $pengampuId);
        $batasHadirMin = PengaturanSekolah::query()->value('batas_hadir_min_persen') ?? 75;

        $bulanSemester = $this->daftarBulanSemester($semesterTerpilih?->semester);
        $barisMatriks = collect();

        if ($pengampuTerpilih !== null) {
            $rekapSemester = DB::table('v_rekap_mapel_semester')
                ->where('pengampu_id', $pengampuTerpilih->id)
                ->orderBy('nama_siswa')
                ->get();

            $bulananRows = DB::table('v_rekap_bulanan_mapel')
                ->where('pengampu_id', $pengampuTerpilih->id)
                ->whereNotNull('bulan')
                ->get()
                ->groupBy('siswa_id');

            $barisMatriks = $rekapSemester->map(function (object $siswa) use ($bulananRows, $bulanSemester): object {
                $perBulan = [];
                $dataBulanSiswa = $bulananRows->get($siswa->siswa_id, collect())->keyBy('bulan');

                foreach ($bulanSemester as $nomorBulan => $namaBulan) {
                    $row = $dataBulanSiswa->get($nomorBulan);
                    $perBulan[$nomorBulan] = [
                        'sakit' => (int) ($row->total_sakit ?? 0),
                        'izin' => (int) ($row->total_izin ?? 0),
                        'alfa' => (int) ($row->total_alfa ?? 0),
                    ];
                }

                $siswa->per_bulan = $perBulan;

                return $siswa;
            });
        }

        return view('guru-mapel.rekap.matriks-bulanan', [
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterId,
            'semesterTerpilih' => $semesterTerpilih,
            'daftarPengampu' => $daftarPengampu,
            'pengampuId' => $pengampuId,
            'pengampuTerpilih' => $pengampuTerpilih,
            'batasHadirMin' => (int) $batasHadirMin,
            'bulanSemester' => $bulanSemester,
            'barisMatriks' => $barisMatriks,
        ]);
    }

    /**
     * Ambil daftar pengampu aktif milik guru pada semester tertentu.
     *
     * @return \Illuminate\Support\Collection<int, Pengampu>
     */
    private function ambilPengampuGuru(?int $guruId, int $semesterId)
    {
        if ($guruId === null || $semesterId === 0) {
            return collect();
        }

        return Pengampu::query()
            ->with(['kelas', 'mapel', 'semester'])
            ->where('guru_id', $guruId)
            ->where('semester_id', $semesterId)
            ->where('aktif', true)
            ->orderBy('kelas_id')
            ->get();
    }

    /**
     * Daftar 6 bulan sesuai semester ganjil (Jul-Des) atau genap (Jan-Jun).
     *
     * @return array<int, string>
     */
    private function daftarBulanSemester(?string $jenisSemester): array
    {
        if ($jenisSemester === 'genap') {
            return [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
            ];
        }

        return [
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }
}
