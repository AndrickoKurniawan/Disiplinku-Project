<?php

namespace App\Http\Controllers\GuruMapel;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\LogAktivitas;
use App\Models\Pengampu;
use App\Models\PengaturanSekolah;
use App\Models\Semester;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use App\Support\SqlView;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            $rekapSiswa = SqlView::table('v_rekap_mapel_semester')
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
        $batasHadirMin = (int) (PengaturanSekolah::query()->value('batas_hadir_min_persen') ?? 75);

        $bulanSemester = $this->daftarBulanSemester($semesterTerpilih?->semester);
        $barisMatriks = $pengampuTerpilih !== null
            ? $this->susunBarisMatriks($pengampuTerpilih, $bulanSemester)
            : collect();

        return view('guru-mapel.rekap.matriks-bulanan', [
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterId,
            'semesterTerpilih' => $semesterTerpilih,
            'daftarPengampu' => $daftarPengampu,
            'pengampuId' => $pengampuId,
            'pengampuTerpilih' => $pengampuTerpilih,
            'batasHadirMin' => $batasHadirMin,
            'bulanSemester' => $bulanSemester,
            'barisMatriks' => $barisMatriks,
        ]);
    }

    /**
     * Cetak PDF Matriks Ketidakhadiran Bulanan khusus kelas & mapel yang diampu Guru Mapel.
     */
    public function cetakMatriksPdf(Request $request): Response
    {
        $pengampu = $this->ambilPengampuTerotorisasi($request);
        $pengaturan = PengaturanSekolah::query()->first() ?? new PengaturanSekolah;
        $batasHadirMin = (int) ($pengaturan->batas_hadir_min_persen ?? 75);
        $bulanSemester = $this->daftarBulanSemester($pengampu->semester?->semester);
        $barisMatriks = $this->susunBarisMatriks($pengampu, $bulanSemester);
        $guru = $pengampu->guru_id ? Guru::query()->find($pengampu->guru_id) : null;

        LogAktivitas::catat(
            aksi: 'cetak_matriks_guru_mapel_pdf',
            modul: 'absensi',
            deskripsi: 'Mencetak PDF Matriks Bulanan '.($pengampu->mapel?->nama_mapel ?? '-').' Kelas '.($pengampu->kelas?->nama_kelas ?? '-').' ('.($pengampu->semester?->nama_semester ?? '-').').',
            request: $request,
        );

        $pdf = Pdf::loadView('pdf.matriks-bulanan-mapel', [
            'pengampu' => $pengampu,
            'guru' => $guru,
            'pengaturan' => $pengaturan,
            'batasHadirMin' => $batasHadirMin,
            'bulanSemester' => $bulanSemester,
            'barisMatriks' => $barisMatriks,
            'logoKabupatenBase64' => $this->muatLogoBase64($pengaturan->logo_kabupaten_path),
            'logoSekolahBase64' => $this->muatLogoBase64($pengaturan->logo_sekolah_path),
        ])->setPaper([0, 0, 609.45, 935.43], 'landscape');

        $slug = Str::slug(($pengampu->kelas?->nama_kelas ?? 'kelas').'-'.($pengampu->mapel?->nama_mapel ?? 'mapel'));
        $namaBerkas = 'matriks-bulanan-'.$slug.'-'.now()->format('Ymd-His').'.pdf';

        if ($request->boolean('unduh')) {
            return $pdf->download($namaBerkas);
        }

        return $pdf->stream($namaBerkas);
    }

    /**
     * Export Excel (.xlsx) Matriks Ketidakhadiran Bulanan khusus kelas & mapel yang diampu Guru Mapel.
     */
    public function exportMatriksExcel(Request $request): StreamedResponse
    {
        $pengampu = $this->ambilPengampuTerotorisasi($request);
        $pengaturan = PengaturanSekolah::query()->first() ?? new PengaturanSekolah;
        $batasHadirMin = (int) ($pengaturan->batas_hadir_min_persen ?? 75);
        $bulanSemester = $this->daftarBulanSemester($pengampu->semester?->semester);
        $barisMatriks = $this->susunBarisMatriks($pengampu, $bulanSemester);
        $guru = $pengampu->guru_id ? Guru::query()->find($pengampu->guru_id) : null;

        LogAktivitas::catat(
            aksi: 'ekspor_matriks_guru_mapel_excel',
            modul: 'absensi',
            deskripsi: 'Mengekspor Excel Matriks Bulanan '.($pengampu->mapel?->nama_mapel ?? '-').' Kelas '.($pengampu->kelas?->nama_kelas ?? '-').' ('.($pengampu->semester?->nama_semester ?? '-').').',
            request: $request,
        );

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Matriks Bulanan');

        $jumlahBulan = count($bulanSemester);
        $colBulanMulai = 4;
        $colBulanAkhir = $colBulanMulai + ($jumlahBulan * 3) - 1;
        $colTotalMulai = $colBulanAkhir + 1;
        $colTotalAkhir = $colTotalMulai + 2;
        $colPersen = $colTotalAkhir + 1;

        $hurufAkhir = Coordinate::stringFromColumnIndex($colPersen);
        $hurufBulanMulai = Coordinate::stringFromColumnIndex($colBulanMulai);
        $hurufBulanAkhir = Coordinate::stringFromColumnIndex($colBulanAkhir);
        $hurufTotalMulai = Coordinate::stringFromColumnIndex($colTotalMulai);
        $hurufTotalAkhir = Coordinate::stringFromColumnIndex($colTotalAkhir);

        // Judul & Identitas
        $namaSekolah = strtoupper((string) ($pengaturan->nama_sekolah ?: 'SMP NEGERI 2 SUNGAI APIT'));
        $namaGuru = $guru?->nama_lengkap ?: ($request->user()?->nama_lengkap ?? '-');
        $labelSemester = $pengampu->semester
            ? ucfirst($pengampu->semester->semester).' • T.A. '.$pengampu->semester->tahun_ajaran
            : '-';

        $sheet->mergeCells("A1:{$hurufAkhir}1");
        $sheet->setCellValue('A1', "MATRIKS KETIDAKHADIRAN BULANAN — {$namaSekolah}");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$hurufAkhir}2");
        $sheet->setCellValue(
            'A2',
            'Mapel: '.($pengampu->mapel?->nama_mapel ?? '-').'   |   Kelas: '.($pengampu->kelas?->nama_kelas ?? '-').'   |   Semester: '.$labelSemester
        );
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A3:{$hurufAkhir}3");
        $sheet->setCellValue('A3', "Guru Pengampu: {$namaGuru}   |   Batas Minimal Kehadiran: {$batasHadirMin}%");
        $sheet->getStyle('A3')->getFont()->setSize(9);
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Header Tabel (3 Baris: Baris 5, 6, 7)
        $r1 = 5;
        $r2 = 6;
        $r3 = 7;

        $sheet->mergeCells("A{$r1}:A{$r3}")->setCellValue("A{$r1}", 'No');
        $sheet->mergeCells("B{$r1}:B{$r3}")->setCellValue("B{$r1}", 'NIS');
        $sheet->mergeCells("C{$r1}:C{$r3}")->setCellValue("C{$r1}", 'Nama Siswa');
        $sheet->mergeCells("{$hurufBulanMulai}{$r1}:{$hurufBulanAkhir}{$r1}")
            ->setCellValue("{$hurufBulanMulai}{$r1}", 'Ketidakhadiran / Bulan / Alasan');
        $sheet->mergeCells("{$hurufTotalMulai}{$r1}:{$hurufTotalAkhir}{$r2}")
            ->setCellValue("{$hurufTotalMulai}{$r1}", 'Total Semester');
        $sheet->mergeCells("{$hurufAkhir}{$r1}:{$hurufAkhir}{$r3}")
            ->setCellValue("{$hurufAkhir}{$r1}", '% Hadir');

        $idxBulan = 0;
        foreach ($bulanSemester as $namaBulan) {
            $cStart = $colBulanMulai + ($idxBulan * 3);
            $hStart = Coordinate::stringFromColumnIndex($cStart);
            $hMid = Coordinate::stringFromColumnIndex($cStart + 1);
            $hEnd = Coordinate::stringFromColumnIndex($cStart + 2);

            $sheet->mergeCells("{$hStart}{$r2}:{$hEnd}{$r2}")->setCellValue("{$hStart}{$r2}", $namaBulan);
            $sheet->setCellValue("{$hStart}{$r3}", 'S');
            $sheet->setCellValue("{$hMid}{$r3}", 'I');
            $sheet->setCellValue("{$hEnd}{$r3}", 'A');
            $idxBulan++;
        }

        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colTotalMulai).$r3, 'S');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colTotalMulai + 1).$r3, 'I');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colTotalMulai + 2).$r3, 'A');

        $sheet->getStyle("A{$r1}:{$hurufAkhir}{$r3}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E2E8F0'],
            ],
        ]);
        $sheet->getStyle("{$hurufBulanMulai}{$r1}:{$hurufBulanAkhir}{$r1}")->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $sheet->getStyle("{$hurufTotalMulai}{$r1}:{$hurufTotalAkhir}{$r3}")->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');

        // Isi Data Siswa
        $rowNum = $r3 + 1;
        foreach ($barisMatriks as $index => $siswa) {
            $diBawahBatas = (float) $siswa->persentase_hadir < $batasHadirMin;

            $sheet->setCellValue("A{$rowNum}", $index + 1);
            $sheet->setCellValue("B{$rowNum}", (string) ($siswa->nis ?? '-'));
            $sheet->setCellValue("C{$rowNum}", $siswa->nama_siswa);

            $idxBulan = 0;
            foreach ($bulanSemester as $nomorBulan => $namaBulan) {
                $b = $siswa->per_bulan[$nomorBulan] ?? ['sakit' => 0, 'izin' => 0, 'alfa' => 0];
                $cStart = $colBulanMulai + ($idxBulan * 3);

                $sheet->setCellValue(Coordinate::stringFromColumnIndex($cStart).$rowNum, (int) $b['sakit']);
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($cStart + 1).$rowNum, (int) $b['izin']);
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($cStart + 2).$rowNum, (int) $b['alfa']);
                $idxBulan++;
            }

            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colTotalMulai).$rowNum, (int) $siswa->total_sakit);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colTotalMulai + 1).$rowNum, (int) $siswa->total_izin);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colTotalMulai + 2).$rowNum, (int) $siswa->total_alfa);
            $sheet->setCellValue("{$hurufAkhir}{$rowNum}", number_format((float) $siswa->persentase_hadir, 1).'%');

            $sheet->getStyle("A{$rowNum}:{$hurufAkhir}{$rowNum}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("C{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            if ($diBawahBatas) {
                $sheet->getStyle("A{$rowNum}:{$hurufAkhir}{$rowNum}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '991B1B']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEE2E2'],
                    ],
                ]);
            }

            $rowNum++;
        }

        $barisTerakhir = max($r3, $rowNum - 1);
        $sheet->getStyle("A{$r1}:{$hurufAkhir}{$barisTerakhir}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB('94A3B8');

        // Lebar Kolom
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(12);
        $sheet->getColumnDimension('C')->setWidth(28);
        for ($col = $colBulanMulai; $col <= $colTotalAkhir; $col++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setWidth(5);
        }
        $sheet->getColumnDimension($hurufAkhir)->setWidth(10);

        $slug = Str::slug(($pengampu->kelas?->nama_kelas ?? 'kelas').'-'.($pengampu->mapel?->nama_mapel ?? 'mapel'));
        $namaBerkas = 'matriks-bulanan-'.$slug.'-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $namaBerkas, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Validasi kepemilikan pengampu milik Guru Mapel yang sedang login.
     */
    private function ambilPengampuTerotorisasi(Request $request): Pengampu
    {
        /** @var User $user */
        $user = $request->user();

        $pengampu = Pengampu::query()
            ->with(['kelas', 'mapel', 'semester'])
            ->findOrFail($request->integer('pengampu_id'));

        abort_unless(
            $user->guru_id !== null && (int) $pengampu->guru_id === (int) $user->guru_id,
            403,
            'Anda hanya berwenang mencetak matriks untuk kelas dan mata pelajaran yang Anda ampu.'
        );

        return $pengampu;
    }

    /**
     * Susun baris matriks ketidakhadiran bulanan untuk satu pengampu.
     *
     * @param  array<int, string>  $bulanSemester
     * @return Collection<int, object>
     */
    private function susunBarisMatriks(Pengampu $pengampu, array $bulanSemester): Collection
    {
        $rekapSemester = SqlView::table('v_rekap_mapel_semester')
            ->where('pengampu_id', $pengampu->id)
            ->orderBy('nama_siswa')
            ->get();

        $bulananRows = SqlView::table('v_rekap_bulanan_mapel')
            ->where('pengampu_id', $pengampu->id)
            ->whereNotNull('bulan')
            ->get()
            ->groupBy('siswa_id');

        return $rekapSemester->map(function (object $siswa) use ($bulananRows, $bulanSemester): object {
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

    /**
     * Ambil daftar pengampu aktif milik guru pada semester tertentu.
     *
     * @return Collection<int, Pengampu>
     */
    private function ambilPengampuGuru(?int $guruId, int $semesterId): Collection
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