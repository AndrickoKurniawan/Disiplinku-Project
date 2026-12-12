<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\Mapel;
use App\Models\Pengampu;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\User;
use App\Services\DashboardAnalitikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        public DashboardAnalitikService $analitikService,
    ) {}

    /**
     * Arahkan pengguna otomatis ke dashboard sesuai peran aktif (active_role) pada session.
     */
    public function index(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return redirect()->route(User::dashboardRouteForRole($user->activeRole()));
    }

    /**
     * Dashboard analitik untuk peran Administrator.
     */
    public function admin(): View
    {
        $semesterAktif = Semester::query()->aktif()->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $batas = $this->analitikService->ambilParameterBatas();
        $peringatanKehadiran = $this->analitikService->peringatanDiniKehadiran(
            $semesterAktif?->id,
            $batas['batas_hadir_min']
        );
        $peringatanPoin = $this->analitikService->peringatanDiniPoin(
            $semesterAktif?->tahun_ajaran
        );
        $ringkasanKasusSp = $this->analitikService->ringkasanKasusDanSp(
            $semesterAktif?->id,
            $semesterAktif?->tahun_ajaran
        );

        $jumlahPeringatanDini = $peringatanKehadiran['total_siswa_unik'] + $peringatanPoin['total_mendekati'];

        $kartuStatistik = [
            [
                'label' => 'Siswa & Rombel Aktif',
                'nilai' => Siswa::query()->where('status_siswa', 'aktif')->count(),
                'keterangan' => Kelas::query()->where('aktif', true)->count().' rombel • '.Mapel::query()->where('aktif', true)->count().' mapel aktif',
                'aksen' => 'zamrud',
            ],
            [
                'label' => 'Pendidik & Akun',
                'nilai' => Guru::query()->where('aktif', true)->count(),
                'keterangan' => User::query()->where('aktif', true)->count().' akun sistem aktif',
                'aksen' => 'emas',
            ],
            [
                'label' => 'Peringatan Dini Siswa',
                'nilai' => $jumlahPeringatanDini,
                'keterangan' => $peringatanKehadiran['total_siswa_unik'].' hadir < '.$batas['batas_hadir_min'].'% • '.$peringatanPoin['total_mendekati'].' poin >= 75',
                'aksen' => 'zamrud',
            ],
            [
                'label' => 'Kasus & SP Terbit',
                'nilai' => $ringkasanKasusSp['kasus']['total'].' / '.$ringkasanKasusSp['sp']['total'],
                'keterangan' => 'Kasus semester ini / SP tahun ajaran',
                'aksen' => 'emas',
            ],
        ];

        $logTerbaru = LogAktivitas::query()
            ->with('user')
            ->latest()
            ->limit(6)
            ->get();

        return view('dashboard.index', [
            'judulHalaman' => 'Dashboard Administrator',
            'deskripsiPeran' => 'Pusat pengelolaan data master akademik, akun multi-role, pemantauan peringatan dini kedisiplinan, laporan periodik, dan audit log sistem.',
            'peranKode' => 'admin',
            'prefixRute' => 'admin',
            'semesterAktif' => $semesterAktif,
            'batasParameter' => $batas,
            'kartuStatistik' => $kartuStatistik,
            'peringatanKehadiran' => $peringatanKehadiran,
            'peringatanPoin' => $peringatanPoin,
            'ringkasanKasusSp' => $ringkasanKasusSp,
            'logTerbaru' => $logTerbaru,
            'daftarPengampu' => collect(),
            'kelasBinaan' => collect(),
            'daftarSemester' => collect(),
            'analitikEksekutif' => null,
        ]);
    }

    /**
     * Dashboard analitik untuk peran Guru Mata Pelajaran.
     */
    public function guruMapel(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $semesterAktif = Semester::query()->aktif()->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $batas = $this->analitikService->ambilParameterBatas();
        $daftarPengampu = collect();
        $totalPertemuan = 0;

        if ($user->guru_id !== null && $semesterAktif !== null) {
            $daftarPengampu = Pengampu::query()
                ->with(['kelas', 'mapel'])
                ->withCount('pertemuan')
                ->where('guru_id', $user->guru_id)
                ->where('semester_id', $semesterAktif->id)
                ->where('aktif', true)
                ->get();

            $totalPertemuan = (int) $daftarPengampu->sum('pertemuan_count');
        }

        $pengampuIds = $daftarPengampu->pluck('id')->all();
        $kelasAmpuIds = $daftarPengampu->pluck('kelas_id')->unique()->values()->all();

        $peringatanKehadiran = $this->analitikService->peringatanDiniKehadiran(
            $semesterAktif?->id,
            $batas['batas_hadir_min'],
            null,
            $pengampuIds
        );
        $peringatanPoin = $this->analitikService->peringatanDiniPoin(
            $semesterAktif?->tahun_ajaran,
            $kelasAmpuIds
        );
        $ringkasanKasusSp = $this->analitikService->ringkasanKasusDanSp(
            $semesterAktif?->id,
            $semesterAktif?->tahun_ajaran,
            $kelasAmpuIds,
            $user->id,
            $pengampuIds
        );

        $kartuStatistik = [
            [
                'label' => 'Kelas & Mapel Diampu',
                'nilai' => $daftarPengampu->count(),
                'keterangan' => (int) $daftarPengampu->sum('jam_per_minggu').' JP/minggu pada semester aktif',
                'aksen' => 'zamrud',
            ],
            [
                'label' => 'Pertemuan Tercatat',
                'nilai' => $totalPertemuan,
                'keterangan' => 'Total sesi tatap muka diinput',
                'aksen' => 'emas',
            ],
            [
                'label' => 'Siswa Kehadiran < '.$batas['batas_hadir_min'].'%',
                'nilai' => $peringatanKehadiran['total_siswa_unik'],
                'keterangan' => $peringatanKehadiran['total_baris'].' catatan mapel di bawah batas hadir',
                'aksen' => 'zamrud',
            ],
            [
                'label' => 'Kasus & Antrean SP Mapel',
                'nilai' => $ringkasanKasusSp['kasus']['total'].' / '.$ringkasanKasusSp['sp']['antrean_alfa'],
                'keterangan' => 'Laporan kelas Anda / siswa perlu SP Alfa',
                'aksen' => 'emas',
            ],
        ];

        return view('dashboard.index', [
            'judulHalaman' => 'Dashboard Guru Mata Pelajaran',
            'deskripsiPeran' => 'Kelola daftar hadir tatap muka per mata pelajaran, pantau peringatan dini kehadiran < '.$batas['batas_hadir_min'].'%, serta laporkan pelanggaran dalam kelas.',
            'peranKode' => 'guru_mapel',
            'prefixRute' => 'guru-mapel',
            'semesterAktif' => $semesterAktif,
            'batasParameter' => $batas,
            'kartuStatistik' => $kartuStatistik,
            'peringatanKehadiran' => $peringatanKehadiran,
            'peringatanPoin' => $peringatanPoin,
            'ringkasanKasusSp' => $ringkasanKasusSp,
            'logTerbaru' => collect(),
            'daftarPengampu' => $daftarPengampu,
            'kelasBinaan' => collect(),
            'daftarSemester' => collect(),
            'analitikEksekutif' => null,
        ]);
    }

    /**
     * Dashboard analitik untuk peran Wali Kelas.
     */
    public function waliKelas(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $semesterAktif = Semester::query()->aktif()->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $batas = $this->analitikService->ambilParameterBatas();
        $kelasBinaan = collect();

        if ($user->guru_id !== null) {
            $kelasBinaan = Kelas::query()
                ->withCount(['anggotaKelas as siswa_aktif_count' => function ($query): void {
                    $query->where('aktif', true);
                }])
                ->where('wali_kelas_id', $user->guru_id)
                ->where('aktif', true)
                ->when($semesterAktif !== null, fn ($q) => $q->where('tahun_ajaran', $semesterAktif->tahun_ajaran))
                ->get();
        }

        $kelasIds = $kelasBinaan->pluck('id')->all();
        $jumlahSiswaBinaan = (int) $kelasBinaan->sum('siswa_aktif_count');

        $peringatanKehadiran = $this->analitikService->peringatanDiniKehadiran(
            $semesterAktif?->id,
            $batas['batas_hadir_min'],
            $kelasIds
        );
        $peringatanPoin = $this->analitikService->peringatanDiniPoin(
            $semesterAktif?->tahun_ajaran,
            $kelasIds
        );
        $ringkasanKasusSp = $this->analitikService->ringkasanKasusDanSp(
            $semesterAktif?->id,
            $semesterAktif?->tahun_ajaran,
            $kelasIds
        );

        $namaKelasLabel = $kelasBinaan->isNotEmpty()
            ? $kelasBinaan->pluck('nama_kelas')->implode(', ')
            : 'Belum Ditugaskan';

        $kartuStatistik = [
            [
                'label' => 'Kelas Binaan ('.$namaKelasLabel.')',
                'nilai' => $jumlahSiswaBinaan.' Siswa',
                'keterangan' => $semesterAktif ? 'Tahun Ajaran '.$semesterAktif->tahun_ajaran : 'Tahun ajaran berjalan',
                'aksen' => 'zamrud',
            ],
            [
                'label' => 'Peringatan Kehadiran < '.$batas['batas_hadir_min'].'%',
                'nilai' => $peringatanKehadiran['total_siswa_unik'],
                'keterangan' => $ringkasanKasusSp['sp']['antrean_alfa'].' kandidat memenuhi batas SP Alfa',
                'aksen' => 'emas',
            ],
            [
                'label' => 'Siswa Poin Waspada',
                'nilai' => $peringatanPoin['total_waspada'],
                'keterangan' => $peringatanPoin['total_mendekati'].' siswa mendekati batas '.$batas['poin_maksimal'].' poin',
                'aksen' => 'zamrud',
            ],
            [
                'label' => 'Kasus & SP Kelas Binaan',
                'nilai' => $ringkasanKasusSp['kasus']['total'].' / '.$ringkasanKasusSp['sp']['total'],
                'keterangan' => $ringkasanKasusSp['panggilan']['total'].' Surat Panggilan Orang Tua',
                'aksen' => 'emas',
            ],
        ];

        return view('dashboard.index', [
            'judulHalaman' => 'Dashboard Wali Kelas',
            'deskripsiPeran' => 'Pemantauan peringatan dini kehadiran & poin siswa kelas binaan, pembinaan jenjang awal, penerbitan surat, serta ekspor laporan kelas.',
            'peranKode' => 'wali_kelas',
            'prefixRute' => 'wali-kelas',
            'semesterAktif' => $semesterAktif,
            'batasParameter' => $batas,
            'kartuStatistik' => $kartuStatistik,
            'peringatanKehadiran' => $peringatanKehadiran,
            'peringatanPoin' => $peringatanPoin,
            'ringkasanKasusSp' => $ringkasanKasusSp,
            'logTerbaru' => collect(),
            'daftarPengampu' => collect(),
            'kelasBinaan' => $kelasBinaan,
            'daftarSemester' => collect(),
            'analitikEksekutif' => null,
        ]);
    }

    /**
     * Dashboard analitik untuk peran Guru Bimbingan Konseling (BK).
     */
    public function bk(): View
    {
        $semesterAktif = Semester::query()->aktif()->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $batas = $this->analitikService->ambilParameterBatas();
        $peringatanKehadiran = $this->analitikService->peringatanDiniKehadiran(
            $semesterAktif?->id,
            $batas['batas_hadir_min']
        );
        $peringatanPoin = $this->analitikService->peringatanDiniPoin(
            $semesterAktif?->tahun_ajaran
        );
        $ringkasanKasusSp = $this->analitikService->ringkasanKasusDanSp(
            $semesterAktif?->id,
            $semesterAktif?->tahun_ajaran
        );

        $totalAntreanSp = $ringkasanKasusSp['sp']['antrean_alfa'] + $ringkasanKasusSp['sp']['antrean_poin'];

        $kartuStatistik = [
            [
                'label' => 'Kasus Aktif / Total',
                'nilai' => ($ringkasanKasusSp['kasus']['baru'] + $ringkasanKasusSp['kasus']['diproses']).' / '.$ringkasanKasusSp['kasus']['total'],
                'keterangan' => $ringkasanKasusSp['kasus']['selesai'].' kasus telah selesai dibina',
                'aksen' => 'zamrud',
            ],
            [
                'label' => 'Peringatan Dini Siswa',
                'nilai' => $peringatanKehadiran['total_siswa_unik'] + $peringatanPoin['total_mendekati'],
                'keterangan' => $peringatanKehadiran['total_siswa_unik'].' hadir < '.$batas['batas_hadir_min'].'% • '.$peringatanPoin['total_mendekati'].' poin >= 75',
                'aksen' => 'emas',
            ],
            [
                'label' => 'Antrean Wajib SP / Sanksi',
                'nilai' => $totalAntreanSp,
                'keterangan' => $ringkasanKasusSp['sp']['antrean_alfa'].' jalur Alfa • '.$ringkasanKasusSp['sp']['antrean_poin'].' jalur Poin',
                'aksen' => 'zamrud',
            ],
            [
                'label' => 'SP & Surat Panggilan',
                'nilai' => $ringkasanKasusSp['sp']['total'].' / '.$ringkasanKasusSp['panggilan']['total'],
                'keterangan' => 'Dokumen SP & panggilan orang tua terbit',
                'aksen' => 'emas',
            ],
        ];

        return view('dashboard.index', [
            'judulHalaman' => 'Dashboard Konseling & Ketertiban (BK)',
            'deskripsiPeran' => 'Pusat pembinaan konseling siswa, pemantauan peringatan dini kehadiran & akumulasi poin (maks '.$batas['poin_maksimal'].'), penerbitan SP, serta ekspor laporan.',
            'peranKode' => 'bk',
            'prefixRute' => 'bk',
            'semesterAktif' => $semesterAktif,
            'batasParameter' => $batas,
            'kartuStatistik' => $kartuStatistik,
            'peringatanKehadiran' => $peringatanKehadiran,
            'peringatanPoin' => $peringatanPoin,
            'ringkasanKasusSp' => $ringkasanKasusSp,
            'logTerbaru' => collect(),
            'daftarPengampu' => collect(),
            'kelasBinaan' => collect(),
            'daftarSemester' => collect(),
            'analitikEksekutif' => null,
        ]);
    }

    /**
     * Dashboard monitoring eksekutif lintas kelas dan semester (read-only) untuk Kepala Sekolah.
     */
    public function kepalaSekolah(Request $request): View
    {
        $daftarSemester = Semester::query()
            ->orderByDesc('tahun_ajaran')
            ->orderByDesc('semester')
            ->get();

        $semesterDefault = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterDefault?->id ?? 0));
        $semesterTerpilih = $daftarSemester->firstWhere('id', $semesterId) ?? $semesterDefault;

        $batas = $this->analitikService->ambilParameterBatas();
        $peringatanKehadiran = $this->analitikService->peringatanDiniKehadiran(
            $semesterTerpilih?->id,
            $batas['batas_hadir_min']
        );
        $peringatanPoin = $this->analitikService->peringatanDiniPoin(
            $semesterTerpilih?->tahun_ajaran
        );
        $ringkasanKasusSp = $this->analitikService->ringkasanKasusDanSp(
            $semesterTerpilih?->id,
            $semesterTerpilih?->tahun_ajaran
        );
        $analitikEksekutif = $this->analitikService->analitikEksekutifKepsek(
            $semesterTerpilih,
            $batas['batas_hadir_min']
        );

        $kartuStatistik = [
            [
                'label' => 'Rata-Rata Kehadiran Mapel',
                'nilai' => number_format($analitikEksekutif['rata_kehadiran_sekolah'], 1).'%',
                'keterangan' => 'Ambang minimum sekolah '.$batas['batas_hadir_min'].'%',
                'aksen' => 'zamrud',
            ],
            [
                'label' => 'Kasus Tata Tertib',
                'nilai' => $ringkasanKasusSp['kasus']['total'],
                'keterangan' => ($ringkasanKasusSp['kasus']['berat'] + $ringkasanKasusSp['kasus']['do']).' kriteria berat/DO tercatat',
                'aksen' => 'emas',
            ],
            [
                'label' => 'Siswa Waspada / SP Aktif',
                'nilai' => ($peringatanKehadiran['total_siswa_unik'] + $peringatanPoin['total_mendekati']).' / '.$ringkasanKasusSp['sp']['total'],
                'keterangan' => 'Siswa peringatan dini / total SP terbit',
                'aksen' => 'zamrud',
            ],
            [
                'label' => 'Kepatuhan Input Absensi',
                'nilai' => number_format($analitikEksekutif['kepatuhan_guru']['persentase'], 1).'%',
                'keterangan' => $analitikEksekutif['kepatuhan_guru']['pengampu_aktif_input'].'/'.$analitikEksekutif['kepatuhan_guru']['total_pengampu'].' kelas ampu • '.$analitikEksekutif['kepatuhan_guru']['total_pertemuan'].' sesi',
                'aksen' => 'emas',
            ],
        ];

        return view('dashboard.index', [
            'judulHalaman' => 'Dashboard Eksekutif Kepala Sekolah',
            'deskripsiPeran' => 'Monitoring eksekutif lintas kelas dan semester: rekap kedisiplinan sekolah, peringatan dini siswa, tren pelanggaran per kategori/pasal, serta status SP dan Surat Panggilan.',
            'peranKode' => 'kepala_sekolah',
            'prefixRute' => 'kepala-sekolah',
            'semesterAktif' => $semesterTerpilih,
            'batasParameter' => $batas,
            'kartuStatistik' => $kartuStatistik,
            'peringatanKehadiran' => $peringatanKehadiran,
            'peringatanPoin' => $peringatanPoin,
            'ringkasanKasusSp' => $ringkasanKasusSp,
            'logTerbaru' => collect(),
            'daftarPengampu' => collect(),
            'kelasBinaan' => collect(),
            'daftarSemester' => $daftarSemester,
            'analitikEksekutif' => $analitikEksekutif,
        ]);
    }
}
