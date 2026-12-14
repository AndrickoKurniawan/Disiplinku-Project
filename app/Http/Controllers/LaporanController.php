<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\Mapel;
use App\Models\Pengampu;
use App\Models\PengaturanSekolah;
use App\Models\Semester;
use App\Models\User;
use App\Services\LaporanExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(
        public LaporanExportService $laporanService,
    ) {}

    /**
     * Halaman pratinjau Modul Laporan & Export (Excel .xlsx & PDF Kop Surat Resmi).
     */
    public function index(Request $request): View
    {
        $konteks = $this->siapkanFilterDanKonteks($request);
        $data = $this->muatDataLaporan($konteks);

        return view('laporan.index', array_merge($konteks, $data, [
            'opsiJenisLaporan' => LaporanExportService::JENIS_LAPORAN,
            'daftarMapel' => Mapel::query()->where('aktif', true)->orderBy('nama_mapel')->get(),
            'batasHadirMin' => (int) (PengaturanSekolah::query()->value('batas_hadir_min_persen') ?? 75),
            'batasPoinMaks' => (int) (PengaturanSekolah::query()->value('poin_maksimal_tahunan') ?? 125),
        ]));
    }

    /**
     * Export laporan terpilih ke format Excel (.xlsx) menggunakan PhpSpreadsheet.
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $konteks = $this->siapkanFilterDanKonteks($request);
        $data = $this->muatDataLaporan($konteks);
        $pengaturan = PengaturanSekolah::query()->first() ?? new PengaturanSekolah;
        $metaFilter = $this->bentukMetaFilter($konteks);

        LogAktivitas::catat(
            aksi: 'ekspor_laporan_excel',
            modul: 'laporan',
            deskripsi: 'Mengekspor '.(LaporanExportService::JENIS_LAPORAN[$konteks['jenis']] ?? 'Laporan').' ke Excel (.xlsx) untuk periode '.$metaFilter['semester_label'].'.',
            request: $request,
        );

        return match ($konteks['jenis']) {
            'poin_tahunan' => $this->laporanService->unduhExcelPoinTahunan($data['dataPoin'], $metaFilter, $pengaturan),
            'sp_panggilan' => $this->laporanService->unduhExcelSpDanPanggilan($data['dataSpPanggilan'], $metaFilter, $pengaturan),
            default => $this->laporanService->unduhExcelAbsensiMapel($data['dataAbsensi'], $metaFilter, $pengaturan),
        };
    }

    /**
     * Cetak / unduh laporan terpilih ke format PDF menggunakan DomPDF dengan Kop Surat resmi.
     */
    public function cetakPdf(Request $request): Response
    {
        $konteks = $this->siapkanFilterDanKonteks($request);
        $data = $this->muatDataLaporan($konteks);
        $pengaturan = PengaturanSekolah::query()->first() ?? new PengaturanSekolah;
        $metaFilter = $this->bentukMetaFilter($konteks);

        LogAktivitas::catat(
            aksi: 'cetak_laporan_pdf',
            modul: 'laporan',
            deskripsi: 'Mencetak PDF '.(LaporanExportService::JENIS_LAPORAN[$konteks['jenis']] ?? 'Laporan').' berkop surat untuk periode '.$metaFilter['semester_label'].'.',
            request: $request,
        );

        $orientasi = $konteks['jenis'] === 'absensi_mapel' ? 'landscape' : 'portrait';

        $pdf = Pdf::loadView('pdf.laporan', array_merge($konteks, $data, [
            'judulLaporan' => LaporanExportService::JENIS_LAPORAN[$konteks['jenis']] ?? 'Laporan Kedisiplinan',
            'metaFilter' => $metaFilter,
            'pengaturan' => $pengaturan,
            'batasHadirMin' => (int) ($pengaturan->batas_hadir_min_persen ?? 75),
            'batasPoinMaks' => (int) ($pengaturan->poin_maksimal_tahunan ?? 125),
            'logoKabupatenBase64' => $this->muatLogoBase64($pengaturan->logo_kabupaten_path),
            'logoSekolahBase64' => $this->muatLogoBase64($pengaturan->logo_sekolah_path),
        ]))->setPaper([0, 0, 609.45, 935.43], $orientasi);

        $namaBerkas = 'laporan-'.str_replace('_', '-', $konteks['jenis']).'-'.now()->format('Ymd-His').'.pdf';

        if ($request->boolean('unduh')) {
            return $pdf->download($namaBerkas);
        }

        return $pdf->stream($namaBerkas);
    }

    /**
     * Cetak PDF Rekap Kehadiran khusus kelas & mapel yang diampu oleh Guru Mapel.
     */
    public function cetakRekapGuruMapelPdf(Request $request): Response
    {
        $paket = $this->siapkanRekapGuruMapel($request);
        /** @var Pengampu $pengampu */
        $pengampu = $paket['pengampu'];
        $pengaturan = PengaturanSekolah::query()->first() ?? new PengaturanSekolah;

        LogAktivitas::catat(
            aksi: 'cetak_rekap_guru_mapel_pdf',
            modul: 'absensi',
            deskripsi: 'Mencetak PDF Rekap Kehadiran '.($pengampu->mapel?->nama_mapel ?? '-').' Kelas '.($pengampu->kelas?->nama_kelas ?? '-').' ('.$paket['metaFilter']['semester_label'].').',
            request: $request,
        );

        $pdf = Pdf::loadView('pdf.laporan', array_merge($paket['konteks'], $paket['data'], [
            'judulLaporan' => 'Rekap Kehadiran Mata Pelajaran '.($pengampu->mapel?->nama_mapel ?? ''),
            'metaFilter' => $paket['metaFilter'],
            'pengaturan' => $pengaturan,
            'batasHadirMin' => (int) ($pengaturan->batas_hadir_min_persen ?? 75),
            'batasPoinMaks' => (int) ($pengaturan->poin_maksimal_tahunan ?? 125),
            'logoKabupatenBase64' => $this->muatLogoBase64($pengaturan->logo_kabupaten_path),
            'logoSekolahBase64' => $this->muatLogoBase64($pengaturan->logo_sekolah_path),
        ]))->setPaper([0, 0, 609.45, 935.43], 'landscape');

        $slugMapel = Str::slug(($pengampu->kelas?->nama_kelas ?? 'kelas').'-'.($pengampu->mapel?->nama_mapel ?? 'mapel'));
        $namaBerkas = 'rekap-kehadiran-'.$slugMapel.'-'.now()->format('Ymd-His').'.pdf';

        if ($request->boolean('unduh')) {
            return $pdf->download($namaBerkas);
        }

        return $pdf->stream($namaBerkas);
    }

    /**
     * Export Excel (.xlsx) Rekap Kehadiran khusus kelas & mapel yang diampu oleh Guru Mapel.
     */
    public function exportRekapGuruMapelExcel(Request $request): StreamedResponse
    {
        $paket = $this->siapkanRekapGuruMapel($request);
        /** @var Pengampu $pengampu */
        $pengampu = $paket['pengampu'];
        $pengaturan = PengaturanSekolah::query()->first() ?? new PengaturanSekolah;

        LogAktivitas::catat(
            aksi: 'ekspor_rekap_guru_mapel_excel',
            modul: 'absensi',
            deskripsi: 'Mengekspor Excel Rekap Kehadiran '.($pengampu->mapel?->nama_mapel ?? '-').' Kelas '.($pengampu->kelas?->nama_kelas ?? '-').' ('.$paket['metaFilter']['semester_label'].').',
            request: $request,
        );

        return $this->laporanService->unduhExcelAbsensiMapel(
            $paket['data']['dataAbsensi'],
            $paket['metaFilter'],
            $pengaturan
        );
    }

    /**
     * Validasi kepemilikan pengampu dan muat data rekap absensi milik Guru Mapel.
     *
     * @return array{pengampu: Pengampu, konteks: array<string, mixed>, data: array<string, mixed>, metaFilter: array{semester_label: string, tahun_ajaran: string, kelas_label: string, rentang_label: string}}
     */
    private function siapkanRekapGuruMapel(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        $pengampu = Pengampu::query()
            ->with(['kelas', 'mapel', 'semester'])
            ->findOrFail($request->integer('pengampu_id'));

        abort_unless(
            $user->guru_id !== null && (int) $pengampu->guru_id === (int) $user->guru_id,
            403,
            'Anda hanya berwenang mencetak rekap untuk kelas dan mata pelajaran yang Anda ampu.'
        );

        $semesterTerpilih = $pengampu->semester;
        $tahunAjaran = $semesterTerpilih?->tahun_ajaran ?? '';

        $dataAbsensi = $this->laporanService->ambilRekapAbsensiMapel(
            $pengampu->semester_id,
            $pengampu->kelas_id,
            $pengampu->mapel_id,
            null,
            null,
            [$pengampu->kelas_id]
        );

        $konteks = [
            'isWaliKelas' => false,
            'prefixRute' => 'guru-mapel',
            'labelPeran' => $user->rolesSummaryLabel(' • '),
            'jenis' => 'absensi_mapel',
            'daftarSemester' => collect([$semesterTerpilih])->filter(),
            'semesterId' => $pengampu->semester_id,
            'semesterTerpilih' => $semesterTerpilih,
            'tahunAjaran' => $tahunAjaran,
            'daftarKelas' => collect([$pengampu->kelas])->filter(),
            'kelasIdsBinaan' => [$pengampu->kelas_id],
            'kelasId' => $pengampu->kelas_id,
            'mapelId' => $pengampu->mapel_id,
            'tanggalMulai' => null,
            'tanggalSelesai' => null,
        ];

        $metaFilter = [
            'semester_label' => $semesterTerpilih
                ? ucfirst($semesterTerpilih->semester).' • T.A. '.$semesterTerpilih->tahun_ajaran
                : '-',
            'tahun_ajaran' => $tahunAjaran ?: '-',
            'kelas_label' => 'Kelas '.($pengampu->kelas?->nama_kelas ?? '-').' — '.($pengampu->mapel?->nama_mapel ?? '-'),
            'rentang_label' => 'Seluruh Periode',
        ];

        return [
            'pengampu' => $pengampu,
            'konteks' => $konteks,
            'data' => [
                'dataAbsensi' => $dataAbsensi,
                'dataPoin' => collect(),
                'dataSpPanggilan' => ['sp' => collect(), 'panggilan' => collect()],
            ],
            'metaFilter' => $metaFilter,
        ];
    }

    /**
     * Siapkan parameter filter tervalidasi dan cakupan terluas seluruh peran pengguna.
     *
     * @return array<string, mixed>
     */
    private function siapkanFilterDanKonteks(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();
        $isWaliKelas = ! $user->hasAnyRole(['admin', 'kepala_sekolah', 'bk']) && $user->hasRole('wali_kelas');
        $prefixRute = match (true) {
            $request->routeIs('admin.*') && $user->hasRole('admin') => 'admin',
            $request->routeIs('kepala-sekolah.*') && $user->hasRole('kepala_sekolah') => 'kepala-sekolah',
            $request->routeIs('bk.*') && $user->hasRole('bk') => 'bk',
            $request->routeIs('wali-kelas.*') && $user->hasRole('wali_kelas') => 'wali-kelas',
            $user->hasRole('admin') => 'admin',
            $user->hasRole('kepala_sekolah') => 'kepala-sekolah',
            $user->hasRole('bk') => 'bk',
            default => 'wali-kelas',
        };

        $jenisInput = $request->string('jenis')->trim()->value();
        $jenis = array_key_exists($jenisInput, LaporanExportService::JENIS_LAPORAN)
            ? $jenisInput
            : 'absensi_mapel';

        $daftarSemester = Semester::query()
            ->orderByDesc('tahun_ajaran')
            ->orderByDesc('semester')
            ->get();

        $semesterAktif = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));
        $semesterTerpilih = $daftarSemester->firstWhere('id', $semesterId) ?? $semesterAktif;
        $tahunAjaran = $semesterTerpilih?->tahun_ajaran ?? '';

        $daftarKelas = $this->daftarKelasSesuaiPeran($isWaliKelas, $request->user()->guru_id, $tahunAjaran);
        $kelasIdsBinaan = $isWaliKelas ? $daftarKelas->pluck('id')->all() : null;

        $kelasId = $request->integer('kelas_id');
        if ($isWaliKelas && $kelasId > 0 && ! in_array($kelasId, $kelasIdsBinaan ?? [], true)) {
            $kelasId = 0;
        }

        $mapelId = $request->integer('mapel_id');
        $tanggalMulai = $this->bersihkanTanggal($request->string('tanggal_mulai')->trim()->value());
        $tanggalSelesai = $this->bersihkanTanggal($request->string('tanggal_selesai')->trim()->value());

        if ($tanggalMulai !== null && $tanggalSelesai !== null && $tanggalMulai > $tanggalSelesai) {
            [$tanggalMulai, $tanggalSelesai] = [$tanggalSelesai, $tanggalMulai];
        }

        return [
            'isWaliKelas' => $isWaliKelas,
            'prefixRute' => $prefixRute,
            'labelPeran' => $user->rolesSummaryLabel(' • '),
            'jenis' => $jenis,
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterTerpilih?->id ?? 0,
            'semesterTerpilih' => $semesterTerpilih,
            'tahunAjaran' => $tahunAjaran,
            'daftarKelas' => $daftarKelas,
            'kelasIdsBinaan' => $kelasIdsBinaan,
            'kelasId' => $kelasId,
            'mapelId' => $mapelId,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
        ];
    }

    /**
     * Muat dataset laporan sesuai tab jenis laporan yang dipilih.
     *
     * @param  array<string, mixed>  $konteks
     * @return array{
     *     dataAbsensi: Collection<int, object>,
     *     dataPoin: Collection<int, object>,
     *     dataSpPanggilan: array{sp: Collection<int, \App\Models\SuratPeringatan>, panggilan: Collection<int, \App\Models\SuratPanggilan>}
     * }
     */
    private function muatDataLaporan(array $konteks): array
    {
        $dataAbsensi = collect();
        $dataPoin = collect();
        $dataSpPanggilan = ['sp' => collect(), 'panggilan' => collect()];

        if ($konteks['jenis'] === 'absensi_mapel') {
            $dataAbsensi = $this->laporanService->ambilRekapAbsensiMapel(
                $konteks['semesterId'] ?: null,
                $konteks['kelasId'] ?: null,
                $konteks['mapelId'] ?: null,
                $konteks['tanggalMulai'],
                $konteks['tanggalSelesai'],
                $konteks['kelasIdsBinaan']
            );
        } elseif ($konteks['jenis'] === 'poin_tahunan') {
            $dataPoin = $this->laporanService->ambilPoinTahunanSiswa(
                $konteks['tahunAjaran'],
                $konteks['kelasId'] ?: null,
                $konteks['tanggalMulai'],
                $konteks['tanggalSelesai'],
                $konteks['kelasIdsBinaan']
            );
        } else {
            $dataSpPanggilan = $this->laporanService->ambilRekapSpDanPanggilan(
                $konteks['semesterTerpilih'],
                $konteks['kelasId'] ?: null,
                $konteks['tanggalMulai'],
                $konteks['tanggalSelesai'],
                $konteks['kelasIdsBinaan']
            );
        }

        return [
            'dataAbsensi' => $dataAbsensi,
            'dataPoin' => $dataPoin,
            'dataSpPanggilan' => $dataSpPanggilan,
        ];
    }

    /**
     * @param  array<string, mixed>  $konteks
     * @return array{semester_label: string, tahun_ajaran: string, kelas_label: string, rentang_label: string}
     */
    private function bentukMetaFilter(array $konteks): array
    {
        /** @var Semester|null $sem */
        $sem = $konteks['semesterTerpilih'];
        $semesterLabel = $sem
            ? ucfirst($sem->semester).' • T.A. '.$sem->tahun_ajaran
            : '-';

        /** @var Collection<int, Kelas> $daftarKelas */
        $daftarKelas = $konteks['daftarKelas'];
        $kelasObj = $konteks['kelasId'] > 0 ? $daftarKelas->firstWhere('id', $konteks['kelasId']) : null;
        $kelasLabel = $kelasObj
            ? 'Kelas '.$kelasObj->nama_kelas
            : ($konteks['isWaliKelas'] ? 'Semua Kelas Binaan' : 'Seluruh Kelas');

        $mulai = $konteks['tanggalMulai'];
        $selesai = $konteks['tanggalSelesai'];
        if ($mulai && $selesai) {
            $rentangLabel = date('d/m/Y', strtotime($mulai)).' s.d. '.date('d/m/Y', strtotime($selesai));
        } elseif ($mulai) {
            $rentangLabel = 'Mulai '.date('d/m/Y', strtotime($mulai));
        } elseif ($selesai) {
            $rentangLabel = 'Sampai '.date('d/m/Y', strtotime($selesai));
        } else {
            $rentangLabel = 'Seluruh Periode';
        }

        return [
            'semester_label' => $semesterLabel,
            'tahun_ajaran' => $konteks['tahunAjaran'] ?: '-',
            'kelas_label' => $kelasLabel,
            'rentang_label' => $rentangLabel,
        ];
    }

    /**
     * @return Collection<int, Kelas>
     */
    private function daftarKelasSesuaiPeran(bool $isWaliKelas, ?int $guruId, string $tahunAjaran): Collection
    {
        $query = Kelas::query()
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->where('aktif', true)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas');

        if ($isWaliKelas) {
            if ($guruId === null) {
                return collect();
            }
            $query->where('wali_kelas_id', $guruId);
        }

        return $query->get();
    }

    private function bersihkanTanggal(string $nilai): ?string
    {
        if ($nilai === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        return $nilai;
    }

    private function muatLogoBase64(?string $relativePath): ?string
    {
        if (! $relativePath) {
            return null;
        }

        $kandidatPaths = [
            public_path($relativePath),
            Storage::disk('public')->path($relativePath),
        ];

        foreach ($kandidatPaths as $fullPath) {
            if (is_file($fullPath) && is_readable($fullPath)) {
                $mime = mime_content_type($fullPath) ?: 'image/png';
                $konten = file_get_contents($fullPath);
                if ($konten !== false) {
                    return 'data:'.$mime.';base64,'.base64_encode($konten);
                }
            }
        }

        return null;
    }
}