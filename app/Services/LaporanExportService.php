<?php

namespace App\Services;

use App\Models\PengaturanSekolah;
use App\Models\Semester;
use App\Models\SuratPanggilan;
use App\Models\SuratPeringatan;
use Illuminate\Support\Collection;
use App\Support\SqlView;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanExportService
{
    /**
     * Daftar jenis laporan resmi yang didukung sistem.
     *
     * @var array<string, string>
     */
    public const JENIS_LAPORAN = [
        'absensi_mapel' => 'Laporan Rekap Absensi per Mata Pelajaran',
        'poin_tahunan' => 'Laporan Poin Pelanggaran Tahunan Siswa',
        'sp_panggilan' => 'Rekap Penerbitan SP & Surat Panggilan Orang Tua',
    ];

    /**
     * Ambil data laporan Rekap Absensi per Mapel (mendukung filter semester, kelas, mapel, dan rentang tanggal).
     *
     * @param  array<int, int>|null  $kelasIdsBinaan
     * @return Collection<int, object>
     */
    public function ambilRekapAbsensiMapel(
        ?int $semesterId,
        ?int $kelasId = null,
        ?int $mapelId = null,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        ?array $kelasIdsBinaan = null,
    ): Collection {
        if ($semesterId === null || $semesterId <= 0 || ($kelasIdsBinaan !== null && empty($kelasIdsBinaan))) {
            return collect();
        }

        $pakaiRentangTanggal = ($tanggalMulai !== null && $tanggalMulai !== '')
            || ($tanggalSelesai !== null && $tanggalSelesai !== '');

        if (! $pakaiRentangTanggal) {
            return SqlView::table('v_rekap_mapel_semester')
                ->where('semester_id', $semesterId)
                ->when($kelasIdsBinaan !== null, fn ($q) => $q->whereIn('kelas_id', $kelasIdsBinaan))
                ->when($kelasId !== null && $kelasId > 0, fn ($q) => $q->where('kelas_id', $kelasId))
                ->when($mapelId !== null && $mapelId > 0, fn ($q) => $q->where('mapel_id', $mapelId))
                ->orderBy('nama_kelas')
                ->orderBy('nama_mapel')
                ->orderBy('nama_siswa')
                ->get();
        }

        return DB::table('pengampu as pg')
            ->join('semester as sm', 'sm.id', '=', 'pg.semester_id')
            ->join('kelas as k', 'k.id', '=', 'pg.kelas_id')
            ->join('mapel as m', 'm.id', '=', 'pg.mapel_id')
            ->join('guru as g', 'g.id', '=', 'pg.guru_id')
            ->join('anggota_kelas as ak', function ($join): void {
                $join->on('ak.kelas_id', '=', 'pg.kelas_id')
                    ->where('ak.aktif', '=', 1);
            })
            ->join('siswa as s', 's.id', '=', 'ak.siswa_id')
            ->leftJoin('pertemuan as pt', function ($join) use ($tanggalMulai, $tanggalSelesai): void {
                $join->on('pt.pengampu_id', '=', 'pg.id');
                if ($tanggalMulai !== null && $tanggalMulai !== '') {
                    $join->whereDate('pt.tanggal', '>=', $tanggalMulai);
                }
                if ($tanggalSelesai !== null && $tanggalSelesai !== '') {
                    $join->whereDate('pt.tanggal', '<=', $tanggalSelesai);
                }
            })
            ->leftJoin('absensi as ab', function ($join): void {
                $join->on('ab.pertemuan_id', '=', 'pt.id')
                    ->on('ab.siswa_id', '=', 's.id');
            })
            ->where('pg.semester_id', $semesterId)
            ->when($kelasIdsBinaan !== null, fn ($q) => $q->whereIn('k.id', $kelasIdsBinaan))
            ->when($kelasId !== null && $kelasId > 0, fn ($q) => $q->where('k.id', $kelasId))
            ->when($mapelId !== null && $mapelId > 0, fn ($q) => $q->where('m.id', $mapelId))
            ->selectRaw("
                pg.id AS pengampu_id,
                sm.id AS semester_id,
                sm.tahun_ajaran,
                sm.semester,
                k.id AS kelas_id,
                k.nama_kelas,
                m.id AS mapel_id,
                m.kode_mapel,
                m.nama_mapel,
                g.nama_lengkap AS nama_guru,
                s.id AS siswa_id,
                s.nis,
                s.nisn,
                s.nama_siswa,
                s.jenis_kelamin,
                COUNT(DISTINCT pt.id) AS total_pertemuan,
                COALESCE(SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END), 0) AS total_sakit,
                COALESCE(SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END), 0) AS total_izin,
                COALESCE(SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END), 0) AS total_alfa,
                GREATEST(
                    0,
                    CAST(COUNT(DISTINCT pt.id) AS SIGNED)
                    - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS SIGNED)
                ) AS total_hadir,
                CASE
                    WHEN COUNT(DISTINCT pt.id) = 0 THEN 100.00
                    ELSE ROUND(
                        (
                            GREATEST(
                                0,
                                CAST(COUNT(DISTINCT pt.id) AS SIGNED)
                                - CAST(COALESCE(SUM(CASE WHEN ab.status IN ('S', 'I', 'A') THEN 1 ELSE 0 END), 0) AS SIGNED)
                            ) * 100.0
                        ) / COUNT(DISTINCT pt.id),
                        2
                    )
                END AS persentase_hadir
            ")
            ->groupBy(
                'pg.id',
                'sm.id',
                'sm.tahun_ajaran',
                'sm.semester',
                'k.id',
                'k.nama_kelas',
                'm.id',
                'm.kode_mapel',
                'm.nama_mapel',
                'g.nama_lengkap',
                's.id',
                's.nis',
                's.nisn',
                's.nama_siswa',
                's.jenis_kelamin'
            )
            ->orderBy('k.nama_kelas')
            ->orderBy('m.nama_mapel')
            ->orderBy('s.nama_siswa')
            ->get();
    }

    /**
     * Ambil data Laporan Poin Pelanggaran Tahunan Siswa (mendukung filter tahun ajaran/semester, kelas, dan rentang tanggal).
     *
     * @param  array<int, int>|null  $kelasIdsBinaan
     * @return Collection<int, object>
     */
    public function ambilPoinTahunanSiswa(
        ?string $tahunAjaran,
        ?int $kelasId = null,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        ?array $kelasIdsBinaan = null,
    ): Collection {
        if ($tahunAjaran === null || $tahunAjaran === '' || ($kelasIdsBinaan !== null && empty($kelasIdsBinaan))) {
            return collect();
        }

        $pakaiRentangTanggal = ($tanggalMulai !== null && $tanggalMulai !== '')
            || ($tanggalSelesai !== null && $tanggalSelesai !== '');

        if (! $pakaiRentangTanggal) {
            return SqlView::table('v_poin_pelanggaran_tahunan')
                ->where('tahun_ajaran', $tahunAjaran)
                ->when($kelasIdsBinaan !== null, fn ($q) => $q->whereIn('kelas_id', $kelasIdsBinaan))
                ->when($kelasId !== null && $kelasId > 0, fn ($q) => $q->where('kelas_id', $kelasId))
                ->orderBy('nama_kelas')
                ->orderByDesc('total_poin')
                ->orderBy('nama_siswa')
                ->get();
        }

        $batasMaks = (int) (PengaturanSekolah::query()->value('poin_maksimal_tahunan') ?? 125);

        return DB::table('anggota_kelas as ak')
            ->join('siswa as s', 's.id', '=', 'ak.siswa_id')
            ->join('kelas as k', 'k.id', '=', 'ak.kelas_id')
            ->leftJoin('kasus_siswa as ks', 'ks.siswa_id', '=', 's.id')
            ->leftJoin('kasus as ka', function ($join) use ($tanggalMulai, $tanggalSelesai): void {
                $join->on('ka.id', '=', 'ks.kasus_id')
                    ->where('ka.status', '<>', 'dibatalkan');
                if ($tanggalMulai !== null && $tanggalMulai !== '') {
                    $join->whereDate('ka.tanggal_kejadian', '>=', $tanggalMulai);
                }
                if ($tanggalSelesai !== null && $tanggalSelesai !== '') {
                    $join->whereDate('ka.tanggal_kejadian', '<=', $tanggalSelesai);
                }
            })
            ->leftJoin('semester as sm', function ($join) use ($tahunAjaran): void {
                $join->on('sm.id', '=', 'ka.semester_id')
                    ->where('sm.tahun_ajaran', '=', $tahunAjaran);
            })
            ->where('ak.aktif', 1)
            ->where('ak.tahun_ajaran', $tahunAjaran)
            ->when($kelasIdsBinaan !== null, fn ($q) => $q->whereIn('k.id', $kelasIdsBinaan))
            ->when($kelasId !== null && $kelasId > 0, fn ($q) => $q->where('k.id', $kelasId))
            ->selectRaw("
                s.id AS siswa_id,
                s.nis,
                s.nisn,
                s.nama_siswa,
                s.jenis_kelamin,
                k.id AS kelas_id,
                k.nama_kelas,
                ak.tahun_ajaran,
                COUNT(DISTINCT CASE WHEN sm.id IS NOT NULL AND ks.peran IN ('pelaku', 'provokator', 'terlibat') THEN ka.id ELSE NULL END) AS jumlah_kasus,
                {$batasMaks} AS batas_poin_maksimal,
                LEAST({$batasMaks}, COALESCE(SUM(CASE WHEN sm.id IS NOT NULL THEN ks.poin_dikenakan ELSE 0 END), 0)) AS total_poin,
                GREATEST(0, CAST({$batasMaks} AS SIGNED) - CAST(COALESCE(SUM(CASE WHEN sm.id IS NOT NULL THEN ks.poin_dikenakan ELSE 0 END), 0) AS SIGNED)) AS sisa_poin,
                CASE
                    WHEN COALESCE(SUM(CASE WHEN sm.id IS NOT NULL THEN ks.poin_dikenakan ELSE 0 END), 0) >= 100 THEN 'kritis'
                    WHEN COALESCE(SUM(CASE WHEN sm.id IS NOT NULL THEN ks.poin_dikenakan ELSE 0 END), 0) >= 75 THEN 'sp1'
                    WHEN COALESCE(SUM(CASE WHEN sm.id IS NOT NULL THEN ks.poin_dikenakan ELSE 0 END), 0) >= 30 THEN 'perhatian'
                    ELSE 'aman'
                END AS kategori_status
            ")
            ->groupBy('s.id', 's.nis', 's.nisn', 's.nama_siswa', 's.jenis_kelamin', 'k.id', 'k.nama_kelas', 'ak.tahun_ajaran')
            ->orderBy('k.nama_kelas')
            ->orderByDesc('total_poin')
            ->orderBy('s.nama_siswa')
            ->get();
    }

    /**
     * Ambil data Rekap Penerbitan SP & Surat Panggilan Orang Tua.
     *
     * @param  array<int, int>|null  $kelasIdsBinaan
     * @return array{sp: Collection<int, SuratPeringatan>, panggilan: Collection<int, SuratPanggilan>}
     */
    public function ambilRekapSpDanPanggilan(
        ?Semester $semester,
        ?int $kelasId = null,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        ?array $kelasIdsBinaan = null,
    ): array {
        if ($semester === null || ($kelasIdsBinaan !== null && empty($kelasIdsBinaan))) {
            return [
                'sp' => collect(),
                'panggilan' => collect(),
            ];
        }

        $daftarSp = SuratPeringatan::query()
            ->with(['siswa', 'kelas', 'mapel', 'aturanSanksiPoin'])
            ->where(function ($q) use ($semester): void {
                $q->where('semester_id', $semester->id)
                    ->orWhere(function ($sub) use ($semester): void {
                        $sub->whereNull('semester_id')
                            ->where('tahun_ajaran', $semester->tahun_ajaran);
                    });
            })
            ->when($kelasIdsBinaan !== null, fn ($q) => $q->whereIn('kelas_id', $kelasIdsBinaan))
            ->when($kelasId !== null && $kelasId > 0, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($tanggalMulai !== null && $tanggalMulai !== '', fn ($q) => $q->whereDate('tanggal_terbit', '>=', $tanggalMulai))
            ->when($tanggalSelesai !== null && $tanggalSelesai !== '', fn ($q) => $q->whereDate('tanggal_terbit', '<=', $tanggalSelesai))
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id')
            ->get();

        $daftarPanggilan = SuratPanggilan::query()
            ->with(['siswa', 'kelas'])
            ->where('semester_id', $semester->id)
            ->when($kelasIdsBinaan !== null, fn ($q) => $q->whereIn('kelas_id', $kelasIdsBinaan))
            ->when($kelasId !== null && $kelasId > 0, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($tanggalMulai !== null && $tanggalMulai !== '', fn ($q) => $q->whereDate('tanggal_surat', '>=', $tanggalMulai))
            ->when($tanggalSelesai !== null && $tanggalSelesai !== '', fn ($q) => $q->whereDate('tanggal_surat', '<=', $tanggalSelesai))
            ->orderByDesc('tanggal_surat')
            ->orderByDesc('id')
            ->get();

        return [
            'sp' => $daftarSp,
            'panggilan' => $daftarPanggilan,
        ];
    }

    /**
     * Unduh berkas Excel (.xlsx) untuk Laporan Rekap Absensi per Mapel.
     *
     * @param  Collection<int, object>  $barisData
     * @param  array<string, string>  $metaFilter
     */
    public function unduhExcelAbsensiMapel(Collection $barisData, array $metaFilter, PengaturanSekolah $pengaturan): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Absensi Mapel');

        $headers = ['No.', 'Kelas', 'NIS', 'Nama Siswa', 'L/P', 'Mata Pelajaran', 'Guru Pengampu', 'Pertemuan', 'Hadir', 'Sakit', 'Izin', 'Alfa', '% Hadir'];
        $barisMulai = $this->tulisHeaderLaporan($sheet, 'LAPORAN REKAPITULASI ABSENSI SISWA PER MATA PELAJARAN', $metaFilter, $pengaturan, count($headers));
        $this->tulisJudulTabel($sheet, $barisMulai, $headers);

        $baris = $barisMulai + 1;
        foreach ($barisData as $idx => $item) {
            $sheet->setCellValue([1, $baris], $idx + 1);
            $sheet->setCellValueExplicit([2, $baris], (string) $item->nama_kelas, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([3, $baris], (string) $item->nis, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([4, $baris], (string) $item->nama_siswa, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([5, $baris], (string) $item->jenis_kelamin, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([6, $baris], (string) $item->nama_mapel, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([7, $baris], (string) $item->nama_guru, DataType::TYPE_STRING);
            $sheet->setCellValue([8, $baris], (int) $item->total_pertemuan);
            $sheet->setCellValue([9, $baris], (int) $item->total_hadir);
            $sheet->setCellValue([10, $baris], (int) $item->total_sakit);
            $sheet->setCellValue([11, $baris], (int) $item->total_izin);
            $sheet->setCellValue([12, $baris], (int) $item->total_alfa);
            $sheet->setCellValue([13, $baris], round((float) $item->persentase_hadir, 2).'%');
            $baris++;
        }

        $this->rapikanTabelDanTandaTangan(
            $sheet,
            $barisMulai,
            max($barisMulai, $baris - 1),
            count($headers),
            [6, 10, 15, 28, 6, 26, 26, 12, 10, 10, 10, 10, 12],
            $pengaturan
        );

        return $this->kirimUnduhan($spreadsheet, 'laporan-rekap-absensi-mapel-'.now()->format('Ymd-His').'.xlsx');
    }

    /**
     * Unduh berkas Excel (.xlsx) untuk Laporan Poin Pelanggaran Tahunan Siswa.
     *
     * @param  Collection<int, object>  $barisData
     * @param  array<string, string>  $metaFilter
     */
    public function unduhExcelPoinTahunan(Collection $barisData, array $metaFilter, PengaturanSekolah $pengaturan): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Poin Pelanggaran Tahunan');

        $headers = ['No.', 'Kelas', 'NIS', 'NISN', 'Nama Siswa', 'L/P', 'Tahun Ajaran', 'Jumlah Kasus', 'Total Poin', 'Batas Maks', 'Sisa Poin', 'Status Kedisiplinan'];
        $barisMulai = $this->tulisHeaderLaporan($sheet, 'LAPORAN AKUMULASI POIN PELANGGARAN TAHUNAN SISWA', $metaFilter, $pengaturan, count($headers));
        $this->tulisJudulTabel($sheet, $barisMulai, $headers);

        $baris = $barisMulai + 1;
        foreach ($barisData as $idx => $item) {
            $labelStatus = match ($item->kategori_status) {
                'kritis' => 'Kritis (>= 100 Poin)',
                'sp1' => 'SP 1 (75 - 99 Poin)',
                'perhatian' => 'Perhatian (30 - 74 Poin)',
                default => 'Aman (< 30 Poin)',
            };

            $sheet->setCellValue([1, $baris], $idx + 1);
            $sheet->setCellValueExplicit([2, $baris], (string) $item->nama_kelas, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([3, $baris], (string) $item->nis, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([4, $baris], (string) ($item->nisn ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([5, $baris], (string) $item->nama_siswa, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([6, $baris], (string) $item->jenis_kelamin, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([7, $baris], (string) $item->tahun_ajaran, DataType::TYPE_STRING);
            $sheet->setCellValue([8, $baris], (int) $item->jumlah_kasus);
            $sheet->setCellValue([9, $baris], (int) $item->total_poin);
            $sheet->setCellValue([10, $baris], (int) $item->batas_poin_maksimal);
            $sheet->setCellValue([11, $baris], (int) $item->sisa_poin);
            $sheet->setCellValueExplicit([12, $baris], $labelStatus, DataType::TYPE_STRING);
            $baris++;
        }

        $this->rapikanTabelDanTandaTangan(
            $sheet,
            $barisMulai,
            max($barisMulai, $baris - 1),
            count($headers),
            [6, 10, 15, 16, 28, 6, 14, 14, 12, 12, 12, 22],
            $pengaturan
        );

        return $this->kirimUnduhan($spreadsheet, 'laporan-poin-pelanggaran-tahunan-'.now()->format('Ymd-His').'.xlsx');
    }

    /**
     * Unduh berkas Excel (.xlsx) untuk Rekap Penerbitan SP & Surat Panggilan Orang Tua (2 Lembar Kerja).
     *
     * @param  array{sp: Collection<int, SuratPeringatan>, panggilan: Collection<int, SuratPanggilan>}  $dataRekap
     * @param  array<string, string>  $metaFilter
     */
    public function unduhExcelSpDanPanggilan(array $dataRekap, array $metaFilter, PengaturanSekolah $pengaturan): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;

        // Sheet 1: Surat Peringatan
        $sheetSp = $spreadsheet->getActiveSheet();
        $sheetSp->setTitle('Surat Peringatan (SP)');
        $headerSp = ['No.', 'Nomor Surat', 'Tanggal Terbit', 'NIS', 'Nama Siswa', 'Kelas', 'Jalur', 'Tingkat / Sanksi', 'Dasar Penerbitan', 'Status Pelacakan'];
        $mulaiSp = $this->tulisHeaderLaporan($sheetSp, 'REKAPITULASI PENERBITAN SURAT PERINGATAN (SP)', $metaFilter, $pengaturan, count($headerSp));
        $this->tulisJudulTabel($sheetSp, $mulaiSp, $headerSp);

        $baris = $mulaiSp + 1;
        foreach ($dataRekap['sp'] as $idx => $sp) {
            $dasar = $sp->jalur === 'alfa'
                ? ($sp->jumlah_alfa_saat_terbit ?? 0).' Alfa'.($sp->mapel ? ' ('.$sp->mapel->nama_mapel.')' : '')
                : ($sp->total_poin_saat_terbit ?? 0).' Poin';
            $tingkat = $sp->tingkat_sp ? 'SP '.$sp->tingkat_sp : ($sp->aturanSanksiPoin?->nama_sanksi ?? 'Peringatan');

            $sheetSp->setCellValue([1, $baris], $idx + 1);
            $sheetSp->setCellValueExplicit([2, $baris], (string) $sp->nomor_surat, DataType::TYPE_STRING);
            $sheetSp->setCellValueExplicit([3, $baris], $sp->tanggal_terbit?->format('d/m/Y') ?? '-', DataType::TYPE_STRING);
            $sheetSp->setCellValueExplicit([4, $baris], (string) ($sp->siswa?->nis ?? '-'), DataType::TYPE_STRING);
            $sheetSp->setCellValueExplicit([5, $baris], (string) ($sp->siswa?->nama_siswa ?? '-'), DataType::TYPE_STRING);
            $sheetSp->setCellValueExplicit([6, $baris], (string) ($sp->kelas?->nama_kelas ?? '-'), DataType::TYPE_STRING);
            $sheetSp->setCellValueExplicit([7, $baris], strtoupper($sp->jalur), DataType::TYPE_STRING);
            $sheetSp->setCellValueExplicit([8, $baris], $tingkat, DataType::TYPE_STRING);
            $sheetSp->setCellValueExplicit([9, $baris], $dasar, DataType::TYPE_STRING);
            $sheetSp->setCellValueExplicit([10, $baris], $sp->labelStatus(), DataType::TYPE_STRING);
            $baris++;
        }

        $this->rapikanTabelDanTandaTangan(
            $sheetSp,
            $mulaiSp,
            max($mulaiSp, $baris - 1),
            count($headerSp),
            [6, 26, 15, 15, 28, 10, 10, 20, 28, 20],
            $pengaturan
        );

        // Sheet 2: Surat Panggilan Orang Tua (Tanpa Catatan Internal / Rincian Kasus sesuai Aturan Mutlak)
        $sheetPg = $spreadsheet->createSheet();
        $sheetPg->setTitle('Surat Panggilan Ortu');
        $headerPg = ['No.', 'Nomor Surat', 'Tanggal Surat', 'NIS', 'Nama Siswa', 'Kelas', 'Tanggal Pertemuan', 'Jam', 'Tempat Pertemuan', 'Keperluan Umum', 'Status Kehadiran'];
        $mulaiPg = $this->tulisHeaderLaporan($sheetPg, 'REKAPITULASI PENERBITAN SURAT PANGGILAN ORANG TUA', $metaFilter, $pengaturan, count($headerPg));
        $this->tulisJudulTabel($sheetPg, $mulaiPg, $headerPg);

        $barisPg = $mulaiPg + 1;
        foreach ($dataRekap['panggilan'] as $idx => $pg) {
            $sheetPg->setCellValue([1, $barisPg], $idx + 1);
            $sheetPg->setCellValueExplicit([2, $barisPg], (string) $pg->nomor_surat, DataType::TYPE_STRING);
            $sheetPg->setCellValueExplicit([3, $barisPg], $pg->tanggal_surat?->format('d/m/Y') ?? '-', DataType::TYPE_STRING);
            $sheetPg->setCellValueExplicit([4, $barisPg], (string) ($pg->siswa?->nis ?? '-'), DataType::TYPE_STRING);
            $sheetPg->setCellValueExplicit([5, $barisPg], (string) ($pg->siswa?->nama_siswa ?? '-'), DataType::TYPE_STRING);
            $sheetPg->setCellValueExplicit([6, $barisPg], (string) ($pg->kelas?->nama_kelas ?? '-'), DataType::TYPE_STRING);
            $sheetPg->setCellValueExplicit([7, $barisPg], $pg->tanggal_pertemuan?->format('d/m/Y') ?? '-', DataType::TYPE_STRING);
            $sheetPg->setCellValueExplicit([8, $barisPg], (string) $pg->jam_pertemuan, DataType::TYPE_STRING);
            $sheetPg->setCellValueExplicit([9, $barisPg], (string) $pg->tempat_pertemuan, DataType::TYPE_STRING);
            $sheetPg->setCellValueExplicit([10, $barisPg], (string) $pg->keperluan_umum, DataType::TYPE_STRING);
            $sheetPg->setCellValueExplicit([11, $barisPg], $pg->labelStatus(), DataType::TYPE_STRING);
            $barisPg++;
        }

        $this->rapikanTabelDanTandaTangan(
            $sheetPg,
            $mulaiPg,
            max($mulaiPg, $barisPg - 1),
            count($headerPg),
            [6, 26, 14, 15, 28, 10, 16, 12, 26, 32, 18],
            $pengaturan
        );

        $spreadsheet->setActiveSheetIndex(0);

        return $this->kirimUnduhan($spreadsheet, 'rekap-sp-dan-surat-panggilan-'.now()->format('Ymd-His').'.xlsx');
    }

    /**
     * Tulis kop ringkas dokumen laporan di bagian atas sheet Excel.
     *
     * @param  array<string, string>  $metaFilter
     */
    private function tulisHeaderLaporan(
        Worksheet $sheet,
        string $judulLaporan,
        array $metaFilter,
        PengaturanSekolah $pengaturan,
        int $jumlahKolom,
    ): int {
        $kolomAkhir = Coordinate::stringFromColumnIndex($jumlahKolom);
        $namaSekolah = strtoupper($pengaturan->nama_sekolah ?: 'SMP NEGERI 2 SUNGAI APIT');

        $sheet->setCellValue('A1', $namaSekolah.' (NPSN: '.($pengaturan->npsn ?: '10403473').')');
        $sheet->mergeCells("A1:{$kolomAkhir}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('0F5132');

        $sheet->setCellValue('A2', $judulLaporan);
        $sheet->mergeCells("A2:{$kolomAkhir}2");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);

        $infoMeta = sprintf(
            'Semester: %s | Kelas: %s | Rentang Tanggal: %s',
            $metaFilter['semester_label'] ?? '-',
            $metaFilter['kelas_label'] ?? 'Semua Kelas',
            $metaFilter['rentang_label'] ?? 'Seluruh Periode Semester'
        );
        $sheet->setCellValue('A3', $infoMeta);
        $sheet->mergeCells("A3:{$kolomAkhir}3");
        $sheet->getStyle('A3')->getFont()->setSize(9)->getColor()->setRGB('475569');

        return 5;
    }

    /**
     * @param  array<int, string>  $headers
     */
    private function tulisJudulTabel(Worksheet $sheet, int $barisHeader, array $headers): void
    {
        foreach ($headers as $idx => $teks) {
            $sheet->setCellValueExplicit([$idx + 1, $barisHeader], $teks, DataType::TYPE_STRING);
        }

        $kolomAkhir = Coordinate::stringFromColumnIndex(count($headers));
        $rentang = "A{$barisHeader}:{$kolomAkhir}{$barisHeader}";
        $gaya = $sheet->getStyle($rentang);
        $gaya->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F5132');
        $gaya->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $gaya->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('D4AF37');
        $sheet->getRowDimension($barisHeader)->setRowHeight(24);
    }

    /**
     * @param  array<int, int>  $lebarKolom
     */
    private function rapikanTabelDanTandaTangan(
        Worksheet $sheet,
        int $barisHeader,
        int $barisAkhirData,
        int $jumlahKolom,
        array $lebarKolom,
        PengaturanSekolah $pengaturan,
    ): void {
        $kolomAkhir = Coordinate::stringFromColumnIndex($jumlahKolom);

        if ($barisAkhirData > $barisHeader) {
            $sheet->getStyle("A{$barisHeader}:{$kolomAkhir}{$barisAkhirData}")
                ->getBorders()
                ->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()
                ->setRGB('CBD5E1');
        }

        foreach ($lebarKolom as $idx => $lebar) {
            $huruf = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->getColumnDimension($huruf)->setWidth($lebar);
        }

        $kolomTtd = Coordinate::stringFromColumnIndex(max(1, $jumlahKolom - 2));
        $barisTtd = $barisAkhirData + 3;
        $kota = $pengaturan->kota_surat ?: 'Sungai Apit';
        $namaKepsek = $pengaturan->nama_kepala_sekolah ?: '........................................';
        $nipKepsek = $pengaturan->nip_kepala_sekolah ?: '-';

        $sheet->setCellValue("{$kolomTtd}{$barisTtd}", $kota.', '.now()->format('d/m/Y'));
        $sheet->setCellValue("{$kolomTtd}".($barisTtd + 1), 'Mengetahui, Kepala '.($pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit'));
        $sheet->setCellValue("{$kolomTtd}".($barisTtd + 5), $namaKepsek);
        $sheet->getStyle("{$kolomTtd}".($barisTtd + 5))->getFont()->setBold(true)->setUnderline(true);
        $sheet->setCellValue("{$kolomTtd}".($barisTtd + 6), 'NIP. '.$nipKepsek);
    }

    private function kirimUnduhan(Spreadsheet $spreadsheet, string $namaBerkas): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $namaBerkas, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
