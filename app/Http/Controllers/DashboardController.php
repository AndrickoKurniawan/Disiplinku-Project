<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kasus;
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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        public DashboardAnalitikService $analitikService,
    ) {}

    /**
     * Arahkan pengguna otomatis ke rute dashboard prioritas tertinggi akun.
     */
    public function index(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return redirect()->route($user->dashboardRoute());
    }

    /**
     * Dashboard terpadu (mendukung peran Administrator maupun multi-role simultan).
     */
    public function admin(Request $request): View
    {
        return $this->tampilkanDashboardGabungan($request);
    }

    /**
     * Dashboard terpadu (mendukung peran Guru Mapel maupun multi-role simultan).
     */
    public function guruMapel(Request $request): View
    {
        return $this->tampilkanDashboardGabungan($request);
    }

    /**
     * Dashboard terpadu (mendukung peran Wali Kelas maupun multi-role simultan).
     */
    public function waliKelas(Request $request): View
    {
        return $this->tampilkanDashboardGabungan($request);
    }

    /**
     * Dashboard terpadu (mendukung peran Guru BK maupun multi-role simultan).
     */
    public function bk(Request $request): View
    {
        return $this->tampilkanDashboardGabungan($request);
    }

    /**
     * Dashboard terpadu (mendukung peran Kepala Sekolah maupun multi-role simultan).
     */
    public function kepalaSekolah(Request $request): View
    {
        return $this->tampilkanDashboardGabungan($request);
    }

    /**
     * Susun data analitik dan seluruh bagian kontekstual sesuai semua peran yang dimiliki pengguna.
     */
    private function tampilkanDashboardGabungan(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->loadMissing('roles');
        $daftarPeran = $user->availableRoles();
        $peranUtama = $user->primaryRole();
        $isMultiRole = count($daftarPeran) > 1;

        $punyaAdmin = $user->hasRole('admin');
        $punyaKepsek = $user->hasRole('kepala_sekolah');
        $punyaBk = $user->hasRole('bk');
        $punyaWaliKelas = $user->hasRole('wali_kelas');
        $punyaGuruMapel = $user->hasRole('guru_mapel');

        $isAdminMurni = $punyaAdmin && ! $punyaKepsek && ! $punyaBk && ! $punyaWaliKelas && ! $punyaGuruMapel;
        $isGuruMapelMurni = $punyaGuruMapel && ! $punyaAdmin && ! $punyaKepsek && ! $punyaBk && ! $punyaWaliKelas;
        $tampilkanPeringatanDini = $punyaBk;

        $daftarSemester = collect();
        if ($punyaKepsek) {
            $daftarSemester = Semester::query()
                ->orderByDesc('tahun_ajaran')
                ->orderByDesc('semester')
                ->get();

            $semesterDefault = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
            $semesterId = (int) ($request->integer('semester_id') ?: ($semesterDefault?->id ?? 0));
            $semesterAktif = $daftarSemester->firstWhere('id', $semesterId) ?? $semesterDefault;
        } else {
            $semesterAktif = Semester::query()->aktif()->first()
                ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();
        }

        $batas = $this->analitikService->ambilParameterBatas();

        $daftarPengampu = collect();
        $totalPertemuan = 0;
        if ($punyaGuruMapel && $user->guru_id !== null && $semesterAktif !== null) {
            $daftarPengampu = Pengampu::query()
                ->with(['kelas', 'mapel'])
                ->withCount('pertemuan')
                ->where('guru_id', $user->guru_id)
                ->where('semester_id', $semesterAktif->id)
                ->where('aktif', true)
                ->get();

            $totalPertemuan = (int) $daftarPengampu->sum('pertemuan_count');
        }

        $kelasBinaan = collect();
        if ($punyaWaliKelas && $user->guru_id !== null) {
            $kelasBinaan = Kelas::query()
                ->withCount(['anggotaKelas as siswa_aktif_count' => function ($query): void {
                    $query->where('aktif', true);
                }])
                ->where('wali_kelas_id', $user->guru_id)
                ->where('aktif', true)
                ->when($semesterAktif !== null, fn ($q) => $q->where('tahun_ajaran', $semesterAktif->tahun_ajaran))
                ->get();
        }

        $cakupanSekolahPenuh = $punyaKepsek || $punyaBk;

        if ($isAdminMurni) {
            $peringatanKehadiran = [
                'daftar' => collect(),
                'total_baris' => 0,
                'total_siswa_unik' => 0,
            ];
            $peringatanPoin = [
                'daftar' => collect(),
                'total_waspada' => 0,
                'total_mendekati' => 0,
            ];
            $ringkasanKasusSp = [
                'kasus' => [
                    'total' => 0,
                    'baru' => 0,
                    'diproses' => 0,
                    'selesai' => 0,
                    'ringan' => 0,
                    'sedang' => 0,
                    'berat' => 0,
                    'do' => 0,
                ],
                'sp' => [
                    'total' => 0,
                    'sp1' => 0,
                    'sp2' => 0,
                    'sp3' => 0,
                    'jalur_alfa' => 0,
                    'jalur_poin' => 0,
                    'menunggu_kepsek' => 0,
                    'diterbitkan' => 0,
                    'diserahkan' => 0,
                    'ditandatangani' => 0,
                    'antrean_alfa' => 0,
                    'antrean_poin' => 0,
                ],
                'panggilan' => [
                    'total' => 0,
                    'diterbitkan' => 0,
                    'hadir' => 0,
                    'tidak_hadir' => 0,
                    'dijadwalkan_ulang' => 0,
                ],
            ];
        } elseif ($isGuruMapelMurni) {
            $pengampuIds = $daftarPengampu->pluck('id')->all();

            $peringatanKehadiran = $this->analitikService->peringatanDiniKehadiran(
                $semesterAktif?->id,
                $batas['batas_hadir_min'],
                null,
                $pengampuIds
            );
            $peringatanPoin = [
                'daftar' => collect(),
                'total_waspada' => 0,
                'total_mendekati' => 0,
            ];

            $kasusGuruBase = Kasus::query()
                ->when($semesterAktif !== null, fn ($q) => $q->where('semester_id', $semesterAktif->id))
                ->where(function ($sub) use ($user, $pengampuIds): void {
                    $sub->where('dilaporkan_oleh', $user->id);
                    if (! empty($pengampuIds)) {
                        $sub->orWhereIn('pengampu_id', $pengampuIds);
                    }
                });

            $ringkasanKasusSp = [
                'kasus' => [
                    'total' => (clone $kasusGuruBase)->count(),
                    'baru' => (clone $kasusGuruBase)->where('status', 'baru')->count(),
                    'diproses' => (clone $kasusGuruBase)->where('status', 'diproses')->count(),
                    'selesai' => (clone $kasusGuruBase)->where('status', 'selesai')->count(),
                    'ringan' => 0,
                    'sedang' => 0,
                    'berat' => 0,
                    'do' => 0,
                ],
                'sp' => [
                    'total' => 0,
                    'sp1' => 0,
                    'sp2' => 0,
                    'sp3' => 0,
                    'jalur_alfa' => 0,
                    'jalur_poin' => 0,
                    'menunggu_kepsek' => 0,
                    'diterbitkan' => 0,
                    'diserahkan' => 0,
                    'ditandatangani' => 0,
                    'antrean_alfa' => 0,
                    'antrean_poin' => 0,
                ],
                'panggilan' => [
                    'total' => 0,
                    'diterbitkan' => 0,
                    'hadir' => 0,
                    'tidak_hadir' => 0,
                    'dijadwalkan_ulang' => 0,
                ],
            ];
        } elseif ($cakupanSekolahPenuh) {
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
        } else {
            $pengampuIds = $punyaGuruMapel ? $daftarPengampu->pluck('id')->all() : null;
            $kelasAmpuIds = $punyaGuruMapel ? $daftarPengampu->pluck('kelas_id')->unique()->values()->all() : [];
            $kelasBinaanIds = $punyaWaliKelas ? $kelasBinaan->pluck('id')->all() : null;
            $gabunganKelasIds = array_values(array_unique(array_merge($kelasBinaanIds ?? [], $kelasAmpuIds)));

            $peringatanKehadiran = $this->analitikService->peringatanDiniKehadiran(
                $semesterAktif?->id,
                $batas['batas_hadir_min'],
                $kelasBinaanIds,
                $pengampuIds
            );
            $peringatanPoin = $this->analitikService->peringatanDiniPoin(
                $semesterAktif?->tahun_ajaran,
                $gabunganKelasIds
            );
            $ringkasanKasusSp = $this->analitikService->ringkasanKasusDanSp(
                $semesterAktif?->id,
                $semesterAktif?->tahun_ajaran,
                $gabunganKelasIds,
                $user->id,
                $pengampuIds,
                $kelasBinaanIds
            );
        }

        $analitikEksekutif = $punyaKepsek
            ? $this->analitikService->analitikEksekutifKepsek($semesterAktif, $batas['batas_hadir_min'])
            : null;

        $logTerbaru = $punyaAdmin
            ? LogAktivitas::query()->with('user')->latest()->limit(8)->get()
            : collect();

        $prefixRute = match (true) {
            $isAdminMurni => 'admin',
            $punyaKepsek => 'kepala-sekolah',
            $punyaBk => 'bk',
            $punyaWaliKelas => 'wali-kelas',
            $punyaGuruMapel => 'guru-mapel',
            default => 'admin',
        };

        [$judulHalaman, $deskripsiPeran] = $this->susunJudulDanDeskripsi($user, $peranUtama, $isMultiRole, $batas);

        $kartuStatistik = $this->susunKartuStatistik(
            peranUtama: $peranUtama,
            isMultiRole: $isMultiRole,
            isAdminMurni: $isAdminMurni,
            isGuruMapelMurni: $isGuruMapelMurni,
            tampilkanPeringatanDini: $tampilkanPeringatanDini,
            punyaGuruMapel: $punyaGuruMapel,
            punyaWaliKelas: $punyaWaliKelas,
            cakupanSekolahPenuh: $cakupanSekolahPenuh,
            batas: $batas,
            semesterAktif: $semesterAktif,
            daftarPengampu: $daftarPengampu,
            totalPertemuan: $totalPertemuan,
            kelasBinaan: $kelasBinaan,
            peringatanKehadiran: $peringatanKehadiran,
            peringatanPoin: $peringatanPoin,
            ringkasanKasusSp: $ringkasanKasusSp,
            analitikEksekutif: $analitikEksekutif,
            prefixRute: $prefixRute,
        );

        return view('dashboard.index', [
            'judulHalaman' => $judulHalaman,
            'deskripsiPeran' => $deskripsiPeran,
            'peranKode' => $peranUtama,
            'daftarPeran' => $daftarPeran,
            'isAdminMurni' => $isAdminMurni,
            'isGuruMapelMurni' => $isGuruMapelMurni,
            'tampilkanPeringatanDini' => $tampilkanPeringatanDini,
            'prefixRute' => $prefixRute,
            'semesterAktif' => $semesterAktif,
            'batasParameter' => $batas,
            'kartuStatistik' => $kartuStatistik,
            'peringatanKehadiran' => $peringatanKehadiran,
            'peringatanPoin' => $peringatanPoin,
            'ringkasanKasusSp' => $ringkasanKasusSp,
            'logTerbaru' => $logTerbaru,
            'daftarPengampu' => $daftarPengampu,
            'kelasBinaan' => $kelasBinaan,
            'daftarSemester' => $daftarSemester,
            'analitikEksekutif' => $analitikEksekutif,
        ]);
    }

    /**
     * @param  array{batas_hadir_min: int, poin_maksimal: int, ambang_mendekati_poin: int}  $batas
     * @return array{0: string, 1: string}
     */
    private function susunJudulDanDeskripsi(User $user, string $peranUtama, bool $isMultiRole, array $batas): array
    {
        if ($isMultiRole) {
            return [
                'Dashboard Terpadu',
                'Pusat kendali terpadu kewenangan '.$user->rolesSummaryLabel(' & ').' untuk memantau kehadiran, pembinaan siswa, dan ketertiban sekolah.',
            ];
        }

        return match ($peranUtama) {
            'admin' => [
                'Dashboard Administrator',
                'Pusat pengelolaan data master akademik, akun multi-role, penugasan pengampu, aturan tata tertib, dan audit log sistem.',
            ],
            'kepala_sekolah' => [
                'Dashboard Eksekutif Kepala Sekolah',
                'Monitoring eksekutif lintas kelas dan semester: rekap kedisiplinan sekolah, tren pelanggaran per kategori/pasal, kepatuhan absensi, serta status SP dan Surat Panggilan.',
            ],
            'bk' => [
                'Dashboard Konseling & Ketertiban (BK)',
                'Pusat pembinaan konseling siswa, pemantauan peringatan dini kehadiran & akumulasi poin (maks '.$batas['poin_maksimal'].'), penerbitan SP, serta ekspor laporan.',
            ],
            'wali_kelas' => [
                'Dashboard Wali Kelas',
                'Pemantauan kehadiran & poin siswa kelas binaan, pembinaan jenjang awal, penerbitan surat, serta ekspor laporan kelas.',
            ],
            default => [
                'Dashboard Guru Mata Pelajaran',
                'Kelola daftar hadir tatap muka, rekap semester, matriks bulanan kelas ampu, serta pelaporan pelanggaran tata tertib.',
            ],
        };
    }

    /**
     * @param  array{batas_hadir_min: int, poin_maksimal: int, ambang_mendekati_poin: int}  $batas
     * @param  Collection<int, Pengampu>  $daftarPengampu
     * @param  Collection<int, Kelas>  $kelasBinaan
     * @param  array<string, mixed>  $peringatanKehadiran
     * @param  array<string, mixed>  $peringatanPoin
     * @param  array<string, mixed>  $ringkasanKasusSp
     * @param  array<string, mixed>|null  $analitikEksekutif
     * @return array<int, array{label: string, nilai: int|string, keterangan: string, aksen: string, prioritas: string, url: ?string, cta: ?string}>
     */
    private function susunKartuStatistik(
        string $peranUtama,
        bool $isMultiRole,
        bool $isAdminMurni,
        bool $isGuruMapelMurni,
        bool $tampilkanPeringatanDini,
        bool $punyaGuruMapel,
        bool $punyaWaliKelas,
        bool $cakupanSekolahPenuh,
        array $batas,
        ?Semester $semesterAktif,
        Collection $daftarPengampu,
        int $totalPertemuan,
        Collection $kelasBinaan,
        array $peringatanKehadiran,
        array $peringatanPoin,
        array $ringkasanKasusSp,
        ?array $analitikEksekutif,
        string $prefixRute = 'admin',
    ): array {
        $ruteJikaAda = fn (string $nama, array $param = []): ?string => Route::has($nama) ? route($nama, $param) : null;

        if ($isAdminMurni) {
            $jumlahPengampuAktif = $semesterAktif !== null
                ? Pengampu::query()->where('semester_id', $semesterAktif->id)->where('aktif', true)->count()
                : 0;
            $logHariIni = LogAktivitas::query()->whereDate('created_at', today())->count();
            $totalLog = LogAktivitas::query()->count();

            return [
                [
                    'label' => 'Siswa & Rombel Aktif',
                    'nilai' => Siswa::query()->where('status_siswa', 'aktif')->count(),
                    'keterangan' => Kelas::query()->where('aktif', true)->count().' rombel • '.Mapel::query()->where('aktif', true)->count().' mapel aktif',
                    'aksen' => 'zamrud',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('admin.siswa.index'),
                    'cta' => 'Kelola Siswa →',
                ],
                [
                    'label' => 'Pendidik & Akun Aktif',
                    'nilai' => Guru::query()->where('aktif', true)->count(),
                    'keterangan' => User::query()->where('aktif', true)->count().' akun sistem aktif',
                    'aksen' => 'emas',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('admin.users.index'),
                    'cta' => 'Kelola Akun →',
                ],
                [
                    'label' => 'Penugasan Pengampu',
                    'nilai' => $jumlahPengampuAktif,
                    'keterangan' => $semesterAktif
                        ? 'Semester '.ucfirst($semesterAktif->semester).' '.$semesterAktif->tahun_ajaran
                        : 'Semester aktif belum diatur',
                    'aksen' => 'zamrud',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('admin.pengampu.index'),
                    'cta' => 'Atur Pengampu →',
                ],
                [
                    'label' => 'Aktivitas Sistem Hari Ini',
                    'nilai' => $logHariIni,
                    'keterangan' => $totalLog.' total catatan log aktivitas',
                    'aksen' => 'emas',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('admin.log-aktivitas.index'),
                    'cta' => 'Lihat Audit Log →',
                ],
            ];
        }

        if ($isGuruMapelMurni) {
            $kasusTotalGuru = (int) ($ringkasanKasusSp['kasus']['total'] ?? 0);
            $kasusAktifGuru = (int) ($ringkasanKasusSp['kasus']['baru'] ?? 0) + (int) ($ringkasanKasusSp['kasus']['diproses'] ?? 0);

            return [
                [
                    'label' => 'Kelas & Mapel Diampu',
                    'nilai' => $daftarPengampu->count(),
                    'keterangan' => (int) $daftarPengampu->sum('jam_per_minggu').' JP/minggu pada semester aktif',
                    'aksen' => 'zamrud',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('guru-mapel.absensi.index'),
                    'cta' => 'Kelola Absensi →',
                ],
                [
                    'label' => 'Pertemuan Tercatat',
                    'nilai' => $totalPertemuan,
                    'keterangan' => 'Total sesi tatap muka diinput',
                    'aksen' => 'emas',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('guru-mapel.rekap.index'),
                    'cta' => 'Lihat Rekap →',
                ],
                [
                    'label' => 'Siswa Hadir < '.$batas['batas_hadir_min'].'%',
                    'nilai' => $peringatanKehadiran['total_siswa_unik'],
                    'keterangan' => $peringatanKehadiran['total_baris'].' catatan mapel di bawah batas hadir',
                    'aksen' => 'zamrud',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('guru-mapel.rekap.index'),
                    'cta' => 'Lihat Rekap Kehadiran →',
                ],
                [
                    'label' => 'Laporan Kasus Anda',
                    'nilai' => $kasusTotalGuru,
                    'keterangan' => $kasusAktifGuru > 0
                        ? $kasusAktifGuru.' laporan sedang ditindaklanjuti BK/Wali Kelas'
                        : 'Pelanggaran yang Anda laporkan semester ini',
                    'aksen' => 'emas',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('guru-mapel.kasus.index'),
                    'cta' => 'Kelola Laporan →',
                ],
            ];
        }

        $jumlahPeringatanDini = (int) $peringatanKehadiran['total_siswa_unik'] + (int) $peringatanPoin['total_mendekati'];
        $antreanAlfa = (int) ($ringkasanKasusSp['sp']['antrean_alfa'] ?? 0);
        $antreanPoin = (int) ($ringkasanKasusSp['sp']['antrean_poin'] ?? 0);
        $totalAntreanSp = $antreanAlfa + $antreanPoin;
        $kasusAktif = (int) ($ringkasanKasusSp['kasus']['baru'] ?? 0) + (int) ($ringkasanKasusSp['kasus']['diproses'] ?? 0);
        $spBelumDiserahkan = (int) ($ringkasanKasusSp['sp']['diterbitkan'] ?? 0);
        $panggilanTertunda = (int) ($ringkasanKasusSp['panggilan']['diterbitkan'] ?? 0)
            + (int) ($ringkasanKasusSp['panggilan']['tidak_hadir'] ?? 0)
            + (int) ($ringkasanKasusSp['panggilan']['dijadwalkan_ulang'] ?? 0);

        if ($isMultiRole && ! $cakupanSekolahPenuh && $punyaGuruMapel && $punyaWaliKelas) {
            $namaKelasLabel = $kelasBinaan->isNotEmpty()
                ? $kelasBinaan->pluck('nama_kelas')->implode(', ')
                : 'Belum Ditugaskan';
            $jumlahSiswaBinaan = (int) $kelasBinaan->sum('siswa_aktif_count');

            return [
                [
                    'label' => 'Kelas & Mapel Diampu',
                    'nilai' => $daftarPengampu->count(),
                    'keterangan' => $totalPertemuan.' sesi • '.(int) $daftarPengampu->sum('jam_per_minggu').' JP/minggu',
                    'aksen' => 'zamrud',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('guru-mapel.absensi.index'),
                    'cta' => 'Kelola Absensi →',
                ],
                [
                    'label' => 'Kelas Binaan ('.$namaKelasLabel.')',
                    'nilai' => $jumlahSiswaBinaan.' Siswa',
                    'keterangan' => $semesterAktif ? 'Tahun Ajaran '.$semesterAktif->tahun_ajaran : 'Tahun ajaran berjalan',
                    'aksen' => 'emas',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('wali-kelas.monitoring.index'),
                    'cta' => 'Monitoring Kelas →',
                ],
                [
                    'label' => 'Kehadiran < '.$batas['batas_hadir_min'].'% & Poin',
                    'nilai' => $jumlahPeringatanDini,
                    'keterangan' => $peringatanKehadiran['total_siswa_unik'].' hadir < '.$batas['batas_hadir_min'].'% • '.$peringatanPoin['total_mendekati'].' poin >= 75',
                    'aksen' => 'zamrud',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('wali-kelas.monitoring.index'),
                    'cta' => 'Lihat Monitoring →',
                ],
                [
                    'label' => 'Kasus & SP Tercatat',
                    'nilai' => $ringkasanKasusSp['kasus']['total'].' / '.$ringkasanKasusSp['sp']['total'],
                    'keterangan' => $ringkasanKasusSp['panggilan']['total'].' Surat Panggilan Orang Tua',
                    'aksen' => 'emas',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('wali-kelas.kasus.index'),
                    'cta' => 'Kelola Kasus & SP →',
                ],
            ];
        }

        if ($peranUtama === 'admin') {
            if ($prefixRute === 'admin') {
                $pengampuAktifSmt = \App\Models\Pengampu::query()
                    ->where('aktif', true)
                    ->when($semesterAktif !== null, fn ($q) => $q->where('semester_id', $semesterAktif->id))
                    ->count();

                return [
                    [
                        'label' => 'Siswa & Rombel Aktif',
                        'nilai' => Siswa::query()->where('status_siswa', 'aktif')->count(),
                        'keterangan' => Kelas::query()->where('aktif', true)->count().' rombel • '.Mapel::query()->where('aktif', true)->count().' mapel aktif',
                        'aksen' => 'zamrud',
                        'prioritas' => 'normal',
                        'url' => $ruteJikaAda('admin.siswa.index'),
                        'cta' => 'Kelola Siswa →',
                    ],
                    [
                        'label' => 'Pendidik & Akun',
                        'nilai' => Guru::query()->where('aktif', true)->count(),
                        'keterangan' => User::query()->where('aktif', true)->count().' akun sistem aktif',
                        'aksen' => 'emas',
                        'prioritas' => 'normal',
                        'url' => $ruteJikaAda('admin.users.index'),
                        'cta' => 'Kelola Akun →',
                    ],
                    [
                        'label' => 'Penugasan Pengampu',
                        'nilai' => $pengampuAktifSmt,
                        'keterangan' => $semesterAktif !== null
                            ? 'TA '.$semesterAktif->tahun_ajaran.' • '.ucfirst($semesterAktif->semester)
                            : 'Belum ada semester aktif',
                        'aksen' => 'zamrud',
                        'prioritas' => 'normal',
                        'url' => $ruteJikaAda('admin.pengampu.index'),
                        'cta' => 'Kelola Pengampu →',
                    ],
                    [
                        'label' => 'Aturan Sanksi Poin',
                        'nilai' => \App\Models\AturanSanksiPoin::query()->where('aktif', true)->count(),
                        'keterangan' => 'Jenjang sanksi poin aktif',
                        'aksen' => 'emas',
                        'prioritas' => 'normal',
                        'url' => $ruteJikaAda('admin.aturan-sanksi.index'),
                        'cta' => 'Kelola Aturan →',
                    ],
                ];
            }

            $urlPoinAdminMulti = $ruteJikaAda($prefixRute.'.monitoring-poin.index')
                ?? $ruteJikaAda($prefixRute.'.laporan.index');
            $urlKasusAdminMulti = $ruteJikaAda($prefixRute.'.kasus.index')
                ?? $ruteJikaAda($prefixRute.'.laporan.index');

            return [
                [
                    'label' => 'Siswa & Rombel Aktif',
                    'nilai' => Siswa::query()->where('status_siswa', 'aktif')->count(),
                    'keterangan' => Kelas::query()->where('aktif', true)->count().' rombel • '.Mapel::query()->where('aktif', true)->count().' mapel aktif',
                    'aksen' => 'zamrud',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('admin.siswa.index'),
                    'cta' => 'Kelola Siswa →',
                ],
                [
                    'label' => 'Pendidik & Akun',
                    'nilai' => Guru::query()->where('aktif', true)->count(),
                    'keterangan' => User::query()->where('aktif', true)->count().' akun sistem aktif',
                    'aksen' => 'emas',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('admin.users.index'),
                    'cta' => 'Kelola Akun →',
                ],
                [
                    'label' => $tampilkanPeringatanDini ? 'Peringatan Dini Siswa' : 'Siswa Hadir Rendah & Poin',
                    'nilai' => $jumlahPeringatanDini,
                    'keterangan' => $peringatanKehadiran['total_siswa_unik'].' hadir < '.$batas['batas_hadir_min'].'% • '.$peringatanPoin['total_mendekati'].' poin >= 75',
                    'aksen' => 'zamrud',
                    'prioritas' => $tampilkanPeringatanDini
                        ? ($totalAntreanSp > 0 ? 'kritis' : ($jumlahPeringatanDini > 0 ? 'bahaya' : 'normal'))
                        : 'normal',
                    'url' => $tampilkanPeringatanDini
                        ? '#pusat-peringatan-dini'
                        : $urlPoinAdminMulti,
                    'cta' => $tampilkanPeringatanDini
                        ? ($jumlahPeringatanDini > 0 ? 'Lihat Peringatan →' : null)
                        : ($urlPoinAdminMulti ? ($ruteJikaAda($prefixRute.'.monitoring-poin.index') ? 'Monitoring Poin →' : 'Lihat Laporan →') : null),
                ],
                [
                    'label' => 'Kasus & SP Terbit',
                    'nilai' => $ringkasanKasusSp['kasus']['total'].' / '.$ringkasanKasusSp['sp']['total'],
                    'keterangan' => $tampilkanPeringatanDini && $totalAntreanSp > 0
                        ? $totalAntreanSp.' antrean SP ('.$antreanAlfa.' Alfa • '.$antreanPoin.' Poin)'
                        : 'Kasus semester ini / SP tahun ajaran',
                    'aksen' => 'emas',
                    'prioritas' => $tampilkanPeringatanDini && $kasusAktif > 0 ? 'peringatan' : 'normal',
                    'url' => $urlKasusAdminMulti,
                    'cta' => $urlKasusAdminMulti ? ($ruteJikaAda($prefixRute.'.kasus.index') ? 'Pantau Kasus →' : 'Lihat Laporan →') : null,
                ],
            ];
        }

        if ($peranUtama === 'kepala_sekolah' && $analitikEksekutif !== null) {
            $rataHadir = (float) $analitikEksekutif['rata_kehadiran_sekolah'];
            $kasusBeratDo = (int) ($ringkasanKasusSp['kasus']['berat'] ?? 0) + (int) ($ringkasanKasusSp['kasus']['do'] ?? 0);

            return [
                [
                    'label' => 'Rata-Rata Kehadiran Mapel',
                    'nilai' => number_format($rataHadir, 1).'%',
                    'keterangan' => 'Ambang minimum sekolah '.$batas['batas_hadir_min'].'%',
                    'aksen' => 'zamrud',
                    'prioritas' => $tampilkanPeringatanDini && $rataHadir > 0 && $rataHadir < $batas['batas_hadir_min'] ? 'bahaya' : 'normal',
                    'url' => $ruteJikaAda('kepala-sekolah.laporan.index'),
                    'cta' => 'Lihat Laporan →',
                ],
                [
                    'label' => 'Kasus Tata Tertib',
                    'nilai' => $ringkasanKasusSp['kasus']['total'],
                    'keterangan' => $kasusBeratDo.' kriteria berat/DO tercatat',
                    'aksen' => 'emas',
                    'prioritas' => $tampilkanPeringatanDini
                        ? ($kasusBeratDo > 0 ? 'bahaya' : ($kasusAktif > 0 ? 'peringatan' : 'normal'))
                        : 'normal',
                    'url' => $ruteJikaAda('kepala-sekolah.laporan.index'),
                    'cta' => 'Rekap Kedisiplinan →',
                ],
                [
                    'label' => 'Siswa Waspada / SP Aktif',
                    'nilai' => $jumlahPeringatanDini.' / '.$ringkasanKasusSp['sp']['total'],
                    'keterangan' => $totalAntreanSp > 0
                        ? $totalAntreanSp.' kandidat SP ('.$antreanAlfa.' Alfa • '.$antreanPoin.' Poin)'
                        : 'Siswa hadir rendah & poin / total SP terbit',
                    'aksen' => 'zamrud',
                    'prioritas' => $tampilkanPeringatanDini
                        ? ($totalAntreanSp > 0 ? 'kritis' : ($jumlahPeringatanDini > 0 ? 'bahaya' : 'normal'))
                        : 'normal',
                    'url' => $ruteJikaAda('kepala-sekolah.daftar-sp.index'),
                    'cta' => 'Lihat Daftar SP →',
                ],
                [
                    'label' => 'Kepatuhan Input Absensi',
                    'nilai' => number_format((float) $analitikEksekutif['kepatuhan_guru']['persentase'], 1).'%',
                    'keterangan' => $analitikEksekutif['kepatuhan_guru']['pengampu_aktif_input'].'/'.$analitikEksekutif['kepatuhan_guru']['total_pengampu'].' kelas ampu • '.$analitikEksekutif['kepatuhan_guru']['total_pertemuan'].' sesi',
                    'aksen' => 'emas',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('kepala-sekolah.kepatuhan.index', ['semester_id' => $semesterAktif?->id]),
                    'cta' => 'Audit Kepatuhan →',
                ],
            ];
        }

        if ($peranUtama === 'bk') {
            $tabAntreanUtama = $antreanAlfa > 0 ? 'alfa' : 'poin';

            return [
                [
                    'label' => 'Kasus Aktif / Total',
                    'nilai' => $kasusAktif.' / '.$ringkasanKasusSp['kasus']['total'],
                    'keterangan' => $ringkasanKasusSp['kasus']['selesai'].' kasus telah selesai dibina',
                    'aksen' => 'zamrud',
                    'prioritas' => $kasusAktif > 0 ? 'peringatan' : 'normal',
                    'url' => $ruteJikaAda('bk.kasus.index'),
                    'cta' => $kasusAktif > 0 ? 'Tindak Lanjuti Kasus →' : null,
                ],
                [
                    'label' => 'Peringatan Dini Siswa',
                    'nilai' => $jumlahPeringatanDini,
                    'keterangan' => $peringatanKehadiran['total_siswa_unik'].' hadir < '.$batas['batas_hadir_min'].'% • '.$peringatanPoin['total_mendekati'].' poin >= 75',
                    'aksen' => 'emas',
                    'prioritas' => $jumlahPeringatanDini > 0 ? 'bahaya' : 'normal',
                    'url' => $ruteJikaAda('bk.monitoring.index'),
                    'cta' => $jumlahPeringatanDini > 0 ? 'Lihat Siswa Kritis →' : null,
                ],
                [
                    'label' => 'Antrean Wajib SP / Sanksi',
                    'nilai' => $totalAntreanSp,
                    'keterangan' => $antreanAlfa.' jalur Alfa • '.$antreanPoin.' jalur Poin',
                    'aksen' => 'zamrud',
                    'prioritas' => $totalAntreanSp > 0 ? 'kritis' : 'normal',
                    'url' => $ruteJikaAda('bk.surat-peringatan.index', ['tab' => $tabAntreanUtama]),
                    'cta' => $totalAntreanSp > 0 ? 'Terbitkan SP →' : null,
                ],
                [
                    'label' => 'SP & Surat Panggilan',
                    'nilai' => $ringkasanKasusSp['sp']['total'].' / '.$ringkasanKasusSp['panggilan']['total'],
                    'keterangan' => ($panggilanTertunda > 0 || $spBelumDiserahkan > 0)
                        ? $panggilanTertunda.' panggilan menunggu • '.$spBelumDiserahkan.' SP belum diserahkan'
                        : 'Dokumen SP & panggilan orang tua terbit',
                    'aksen' => 'emas',
                    'prioritas' => ($panggilanTertunda > 0 || $spBelumDiserahkan > 0) ? 'peringatan' : 'normal',
                    'url' => $panggilanTertunda > 0
                        ? $ruteJikaAda('bk.surat-panggilan.index')
                        : $ruteJikaAda('bk.surat-peringatan.index'),
                    'cta' => $panggilanTertunda > 0
                        ? 'Cek Panggilan Ortu →'
                        : ($spBelumDiserahkan > 0 ? 'Lacak Penyerahan SP →' : null),
                ],
            ];
        }

        if ($peranUtama === 'wali_kelas') {
            $namaKelasLabel = $kelasBinaan->isNotEmpty()
                ? $kelasBinaan->pluck('nama_kelas')->implode(', ')
                : 'Belum Ditugaskan';
            $jumlahSiswaBinaan = (int) $kelasBinaan->sum('siswa_aktif_count');

            return [
                [
                    'label' => 'Kelas Binaan ('.$namaKelasLabel.')',
                    'nilai' => $jumlahSiswaBinaan.' Siswa',
                    'keterangan' => $semesterAktif ? 'Tahun Ajaran '.$semesterAktif->tahun_ajaran : 'Tahun ajaran berjalan',
                    'aksen' => 'zamrud',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('wali-kelas.monitoring.index'),
                    'cta' => 'Monitoring Kelas →',
                ],
                [
                    'label' => 'Siswa Hadir < '.$batas['batas_hadir_min'].'%',
                    'nilai' => $peringatanKehadiran['total_siswa_unik'],
                    'keterangan' => $peringatanKehadiran['total_baris'].' catatan mapel di bawah batas hadir',
                    'aksen' => 'emas',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('wali-kelas.monitoring.index'),
                    'cta' => 'Lihat Monitoring Kehadiran →',
                ],
                [
                    'label' => 'Siswa Poin Waspada',
                    'nilai' => $peringatanPoin['total_waspada'],
                    'keterangan' => $peringatanPoin['total_mendekati'].' siswa mendekati batas '.$batas['poin_maksimal'].' poin',
                    'aksen' => 'zamrud',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('wali-kelas.monitoring-poin.index'),
                    'cta' => 'Lihat Monitoring Poin →',
                ],
                [
                    'label' => 'Kasus & SP Kelas Binaan',
                    'nilai' => $ringkasanKasusSp['kasus']['total'].' / '.$ringkasanKasusSp['sp']['total'],
                    'keterangan' => $ringkasanKasusSp['panggilan']['total'].' Surat Panggilan Orang Tua',
                    'aksen' => 'emas',
                    'prioritas' => 'normal',
                    'url' => $ruteJikaAda('wali-kelas.kasus.index'),
                    'cta' => 'Kelola Kasus & SP →',
                ],
            ];
        }

        return [
            [
                'label' => 'Kelas & Mapel Diampu',
                'nilai' => $daftarPengampu->count(),
                'keterangan' => (int) $daftarPengampu->sum('jam_per_minggu').' JP/minggu pada semester aktif',
                'aksen' => 'zamrud',
                'prioritas' => 'normal',
                'url' => $ruteJikaAda('guru-mapel.absensi.index'),
                'cta' => 'Kelola Absensi →',
            ],
            [
                'label' => 'Pertemuan Tercatat',
                'nilai' => $totalPertemuan,
                'keterangan' => 'Total sesi tatap muka diinput',
                'aksen' => 'emas',
                'prioritas' => 'normal',
                'url' => $ruteJikaAda('guru-mapel.rekap.index'),
                'cta' => 'Lihat Rekap →',
            ],
            [
                'label' => 'Siswa Hadir < '.$batas['batas_hadir_min'].'%',
                'nilai' => $peringatanKehadiran['total_siswa_unik'],
                'keterangan' => $peringatanKehadiran['total_baris'].' catatan mapel di bawah batas hadir',
                'aksen' => 'zamrud',
                'prioritas' => 'normal',
                'url' => $ruteJikaAda('guru-mapel.rekap.index'),
                'cta' => 'Lihat Rekap Kehadiran →',
            ],
            [
                'label' => 'Laporan Kasus Anda',
                'nilai' => $ringkasanKasusSp['kasus']['total'],
                'keterangan' => 'Pelanggaran kelas Anda semester ini',
                'aksen' => 'emas',
                'prioritas' => 'normal',
                'url' => $ruteJikaAda('guru-mapel.kasus.index'),
                'cta' => 'Kelola Laporan →',
            ],
        ];
    }
}