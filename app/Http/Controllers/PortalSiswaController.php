<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\KasusSiswa;
use App\Models\Mapel;
use App\Models\PengaturanSekolah;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\SuratPanggilan;
use App\Models\SuratPeringatan;
use Illuminate\Http\Request;
use App\Support\SqlView;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PortalSiswaController extends Controller
{
    /**
     * Kolom aman Surat Peringatan (tanpa catatan_internal & tanpa catatan_kepsek).
     *
     * @var array<int, string>
     */
    private const KOLOM_AMAN_SP = [
        'id',
        'nomor_surat',
        'jalur',
        'siswa_id',
        'kelas_id',
        'semester_id',
        'tahun_ajaran',
        'mapel_id',
        'aturan_sp_id',
        'aturan_sanksi_poin_id',
        'tingkat_sp',
        'jumlah_alfa_saat_terbit',
        'total_poin_saat_terbit',
        'tanggal_terbit',
        'alasan_ringkas',
        'perlu_materai',
        'skorsing_mulai',
        'skorsing_selesai',
        'status',
        'created_at',
        'updated_at',
    ];

    /**
     * Kolom aman Surat Panggilan Orang Tua (tanpa catatan_internal).
     *
     * @var array<int, string>
     */
    private const KOLOM_AMAN_PANGGILAN = [
        'id',
        'nomor_surat',
        'siswa_id',
        'kelas_id',
        'semester_id',
        'surat_peringatan_id',
        'kasus_id',
        'tanggal_surat',
        'tanggal_pertemuan',
        'jam_pertemuan',
        'tempat_pertemuan',
        'keperluan_umum',
        'menghadap_kepada',
        'status',
        'hasil_pertemuan',
        'created_at',
        'updated_at',
    ];

    /**
     * Beranda Portal Siswa (ringkasan kehadiran semester, poin tahunan, dan surat resmi pribadi).
     */
    public function dashboard(): View
    {
        $siswaId = (int) auth()->user()->siswa_id;
        if ($siswaId <= 0) {
            abort(403, 'Akun siswa tidak terhubung dengan data peserta didik.');
        }

        $siswa = Siswa::query()->whereKey($siswaId)->firstOrFail();
        $semesterAktif = Semester::query()->aktif()->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $tahunAjaran = $semesterAktif?->tahun_ajaran;
        $anggotaKelas = $this->ambilAnggotaKelasAktif($siswaId, $tahunAjaran);
        $batas = $this->ambilBatasSekolah();

        $rekapMapel = $semesterAktif !== null
            ? SqlView::table('v_rekap_mapel_semester')
                ->where('siswa_id', $siswaId)
                ->where('semester_id', $semesterAktif->id)
                ->orderBy('nama_mapel')
                ->get()
            : collect();

        $mapelAdaPertemuan = $rekapMapel->where('total_pertemuan', '>', 0);
        $rataKehadiran = $mapelAdaPertemuan->isNotEmpty()
            ? round((float) $mapelAdaPertemuan->avg('persentase_hadir'), 1)
            : 100.0;
        $jumlahMapelRendah = $mapelAdaPertemuan
            ->filter(fn ($baris): bool => (float) $baris->persentase_hadir < $batas['batas_hadir_min'])
            ->count();

        $ringkasanAbsensi = [
            'rata_hadir' => $rataKehadiran,
            'total_mapel' => $rekapMapel->count(),
            'mapel_bawah_batas' => $jumlahMapelRendah,
            'total_pertemuan' => (int) $rekapMapel->sum('total_pertemuan'),
            'total_hadir' => (int) $rekapMapel->sum('total_hadir'),
            'total_sakit' => (int) $rekapMapel->sum('total_sakit'),
            'total_izin' => (int) $rekapMapel->sum('total_izin'),
            'total_alfa' => (int) $rekapMapel->sum('total_alfa'),
        ];

        $rekapPoin = $tahunAjaran !== null
            ? SqlView::table('v_poin_pelanggaran_tahunan')
                ->where('siswa_id', $siswaId)
                ->where('tahun_ajaran', $tahunAjaran)
                ->first()
            : null;

        $totalPoin = (int) ($rekapPoin->total_poin ?? 0);
        $batasPoin = (int) ($rekapPoin->batas_poin_maksimal ?? $batas['poin_maksimal']);
        $sisaPoin = (int) ($rekapPoin->sisa_poin ?? max(0, $batasPoin - $totalPoin));
        $jumlahKasus = (int) ($rekapPoin->jumlah_kasus ?? 0);
        $kategoriPoin = (string) ($rekapPoin->kategori_status ?? 'aman');

        $jumlahSp = SuratPeringatan::query()
            ->where('siswa_id', $siswaId)
            ->whereNotIn('status', ['draft', 'dibatalkan'])
            ->when($tahunAjaran !== null, fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->count();

        $jumlahPanggilan = SuratPanggilan::query()
            ->where('siswa_id', $siswaId)
            ->whereNotIn('status', ['draft', 'dibatalkan'])
            ->when($semesterAktif !== null, fn ($q) => $q->where('semester_id', $semesterAktif->id))
            ->count();

        $panggilanTerdekat = SuratPanggilan::query()
            ->select(self::KOLOM_AMAN_PANGGILAN)
            ->where('siswa_id', $siswaId)
            ->whereIn('status', ['diterbitkan', 'dijadwalkan_ulang'])
            ->orderBy('tanggal_pertemuan')
            ->first();

        return view('siswa.dashboard', [
            'siswa' => $siswa,
            'semesterAktif' => $semesterAktif,
            'anggotaKelas' => $anggotaKelas,
            'batas' => $batas,
            'rekapMapel' => $rekapMapel,
            'ringkasanAbsensi' => $ringkasanAbsensi,
            'ringkasanPoin' => [
                'total_poin' => $totalPoin,
                'batas_poin' => $batasPoin,
                'sisa_poin' => $sisaPoin,
                'jumlah_kasus' => $jumlahKasus,
                'kategori_status' => $kategoriPoin,
            ],
            'jumlahSp' => $jumlahSp,
            'jumlahPanggilan' => $jumlahPanggilan,
            'panggilanTerdekat' => $panggilanTerdekat,
        ]);
    }

    /**
     * Halaman Rekap Kehadiran per Mata Pelajaran & Riwayat Tatap Muka Siswa.
     */
    public function absensi(Request $request): View
    {
        $siswaId = (int) auth()->user()->siswa_id;
        if ($siswaId <= 0) {
            abort(403, 'Akun siswa tidak terhubung dengan data peserta didik.');
        }

        $siswa = Siswa::query()->whereKey($siswaId)->firstOrFail();
        $daftarSemester = Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
        $semesterDefault = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterDefault?->id ?? 0));
        $semesterTerpilih = $daftarSemester->firstWhere('id', $semesterId) ?? $semesterDefault;
        $semesterId = (int) ($semesterTerpilih?->id ?? 0);

        $mapelId = $request->integer('mapel_id');
        $filterStatus = trim((string) $request->query('status', ''));
        $batas = $this->ambilBatasSekolah();

        $rekapMapel = $semesterId > 0
            ? SqlView::table('v_rekap_mapel_semester')
                ->where('siswa_id', $siswaId)
                ->where('semester_id', $semesterId)
                ->when($mapelId > 0, fn ($q) => $q->where('mapel_id', $mapelId))
                ->orderBy('nama_mapel')
                ->get()
            : collect();

        $opsiMapel = $semesterId > 0
            ? SqlView::table('v_rekap_mapel_semester')
                ->where('siswa_id', $siswaId)
                ->where('semester_id', $semesterId)
                ->orderBy('nama_mapel')
                ->pluck('nama_mapel', 'mapel_id')
                ->all()
            : Mapel::query()->where('aktif', true)->orderBy('nama_mapel')->pluck('nama_mapel', 'id')->all();

        $queryPertemuan = DB::table('pertemuan as pt')
            ->join('pengampu as pg', 'pg.id', '=', 'pt.pengampu_id')
            ->join('mapel as m', 'm.id', '=', 'pg.mapel_id')
            ->join('kelas as k', 'k.id', '=', 'pg.kelas_id')
            ->join('guru as g', 'g.id', '=', 'pg.guru_id')
            ->join('anggota_kelas as ak', function ($join) use ($siswaId): void {
                $join->on('ak.kelas_id', '=', 'pg.kelas_id')
                    ->where('ak.siswa_id', '=', $siswaId)
                    ->where('ak.aktif', '=', 1);
            })
            ->leftJoin('absensi as ab', function ($join) use ($siswaId): void {
                $join->on('ab.pertemuan_id', '=', 'pt.id')
                    ->where('ab.siswa_id', '=', $siswaId);
            })
            ->where('pg.semester_id', $semesterId)
            ->when($mapelId > 0, fn ($q) => $q->where('pg.mapel_id', $mapelId))
            ->when(in_array($filterStatus, ['H', 'S', 'I', 'A'], true), function ($q) use ($filterStatus): void {
                if ($filterStatus === 'H') {
                    $q->where(function ($sub): void {
                        $sub->whereNull('ab.status')->orWhere('ab.status', 'H');
                    });
                } else {
                    $q->where('ab.status', $filterStatus);
                }
            })
            ->select([
                'pt.id',
                'pt.pertemuan_ke',
                'pt.tanggal',
                'pt.jam_ke',
                'pt.materi',
                'm.kode_mapel',
                'm.nama_mapel',
                'k.nama_kelas',
                'g.nama_lengkap as nama_guru',
                DB::raw("COALESCE(ab.status, 'H') as status_kehadiran"),
                'ab.keterangan',
            ])
            ->orderByDesc('pt.tanggal')
            ->orderByDesc('pt.pertemuan_ke');

        $riwayatPertemuan = $queryPertemuan->paginate(15)->withQueryString();

        return view('siswa.absensi', [
            'siswa' => $siswa,
            'daftarSemester' => $daftarSemester,
            'semesterTerpilih' => $semesterTerpilih,
            'semesterId' => $semesterId,
            'opsiMapel' => $opsiMapel,
            'mapelId' => $mapelId,
            'filterStatus' => $filterStatus,
            'batas' => $batas,
            'rekapMapel' => $rekapMapel,
            'riwayatPertemuan' => $riwayatPertemuan,
        ]);
    }

    /**
     * Halaman Akumulasi Poin Tahunan & Riwayat Catatan Kedisiplinan Pribadi (tanpa nama siswa lain).
     */
    public function pelanggaran(Request $request): View
    {
        $siswaId = (int) auth()->user()->siswa_id;
        if ($siswaId <= 0) {
            abort(403, 'Akun siswa tidak terhubung dengan data peserta didik.');
        }

        $siswa = Siswa::query()->whereKey($siswaId)->firstOrFail();
        $daftarTahunAjaran = Semester::query()
            ->select('tahun_ajaran')
            ->distinct()
            ->orderByDesc('tahun_ajaran')
            ->pluck('tahun_ajaran');

        $semesterAktif = Semester::query()->aktif()->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $tahunAjaran = trim((string) $request->query('tahun_ajaran', ''))
            ?: ($semesterAktif?->tahun_ajaran ?? ($daftarTahunAjaran->first() ?? ''));

        $batas = $this->ambilBatasSekolah();

        $rekapPoin = $tahunAjaran !== ''
            ? SqlView::table('v_poin_pelanggaran_tahunan')
                ->where('siswa_id', $siswaId)
                ->where('tahun_ajaran', $tahunAjaran)
                ->first()
            : null;

        $totalPoin = (int) ($rekapPoin->total_poin ?? 0);
        $batasPoin = (int) ($rekapPoin->batas_poin_maksimal ?? $batas['poin_maksimal']);
        $sisaPoin = (int) ($rekapPoin->sisa_poin ?? max(0, $batasPoin - $totalPoin));
        $jumlahKasus = (int) ($rekapPoin->jumlah_kasus ?? 0);
        $kategoriStatus = (string) ($rekapPoin->kategori_status ?? 'aman');

        $daftarCatatan = KasusSiswa::query()
            ->select(['id', 'kasus_id', 'siswa_id', 'kelas_id', 'peran', 'poin_dikenakan', 'catatan', 'created_at'])
            ->where('siswa_id', $siswaId)
            ->whereHas('kasus', function ($q) use ($tahunAjaran): void {
                $q->where('status', '<>', 'dibatalkan')
                    ->when($tahunAjaran !== '', function ($sub) use ($tahunAjaran): void {
                        $sub->whereHas('semester', fn ($sm) => $sm->where('tahun_ajaran', $tahunAjaran));
                    });
            })
            ->with([
                'kelas:id,nama_kelas',
                'kasus' => function ($q): void {
                    $q->select([
                        'id',
                        'kode_kasus',
                        'semester_id',
                        'jenis_pelanggaran_id',
                        'tanggal_kejadian',
                        'waktu_kejadian',
                        'lokasi_kejadian',
                        'detail_lokasi',
                        'hukuman_langsung_diberikan',
                        'status',
                    ])->with([
                        'semester:id,nama_semester,tahun_ajaran,semester',
                        'jenisPelanggaran:id,kode,nama_jenis,kriteria,bobot_poin',
                        'tindakLanjut:id,kasus_id,tanggal_tindakan,jenis_tindakan,uraian_tindakan,hasil_tindakan,tindak_lanjut_berikutnya',
                    ]);
                },
            ])
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('siswa.pelanggaran', [
            'siswa' => $siswa,
            'daftarTahunAjaran' => $daftarTahunAjaran,
            'tahunAjaran' => $tahunAjaran,
            'ringkasanPoin' => [
                'total_poin' => $totalPoin,
                'batas_poin' => $batasPoin,
                'sisa_poin' => $sisaPoin,
                'jumlah_kasus' => $jumlahKasus,
                'kategori_status' => $kategoriStatus,
            ],
            'daftarCatatan' => $daftarCatatan,
        ]);
    }

    /**
     * Halaman Riwayat Surat Peringatan (SP) & Surat Panggilan Orang Tua milik siswa sendiri (tanpa catatan_internal).
     */
    public function surat(Request $request): View
    {
        $siswaId = (int) auth()->user()->siswa_id;
        if ($siswaId <= 0) {
            abort(403, 'Akun siswa tidak terhubung dengan data peserta didik.');
        }

        $siswa = Siswa::query()->whereKey($siswaId)->firstOrFail();
        $tab = $request->query('tab') === 'panggilan' ? 'panggilan' : 'sp';

        $daftarSp = SuratPeringatan::query()
            ->select(self::KOLOM_AMAN_SP)
            ->with([
                'kelas:id,nama_kelas',
                'semester:id,nama_semester,tahun_ajaran,semester',
                'mapel:id,nama_mapel',
                'aturanSanksiPoin:id,nama_sanksi,jenjang,batas_poin',
            ])
            ->where('siswa_id', $siswaId)
            ->whereNotIn('status', ['draft', 'dibatalkan'])
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'page_sp')
            ->withQueryString();

        $daftarPanggilan = SuratPanggilan::query()
            ->select(self::KOLOM_AMAN_PANGGILAN)
            ->with([
                'kelas:id,nama_kelas',
                'semester:id,nama_semester,tahun_ajaran,semester',
            ])
            ->where('siswa_id', $siswaId)
            ->whereNotIn('status', ['draft', 'dibatalkan'])
            ->orderByDesc('tanggal_pertemuan')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'page_panggilan')
            ->withQueryString();

        return view('siswa.surat', [
            'siswa' => $siswa,
            'tab' => $tab,
            'daftarSp' => $daftarSp,
            'daftarPanggilan' => $daftarPanggilan,
        ]);
    }

    private function ambilAnggotaKelasAktif(int $siswaId, ?string $tahunAjaran): ?AnggotaKelas
    {
        return AnggotaKelas::query()
            ->with(['kelas.waliKelas'])
            ->where('siswa_id', $siswaId)
            ->where('aktif', true)
            ->when($tahunAjaran !== null, fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->first()
            ?? AnggotaKelas::query()
                ->with(['kelas.waliKelas'])
                ->where('siswa_id', $siswaId)
                ->where('aktif', true)
                ->orderByDesc('tahun_ajaran')
                ->first();
    }

    /**
     * @return array{batas_hadir_min: int, poin_maksimal: int}
     */
    private function ambilBatasSekolah(): array
    {
        $pengaturan = PengaturanSekolah::query()->first();
        $batasHadirMin = (int) ($pengaturan?->batas_hadir_min_persen ?? 75);
        $poinMaksimal = (int) ($pengaturan?->poin_maksimal_tahunan ?? 125);

        return [
            'batas_hadir_min' => $batasHadirMin > 0 ? $batasHadirMin : 75,
            'poin_maksimal' => $poinMaksimal > 0 ? $poinMaksimal : 125,
        ];
    }
}
