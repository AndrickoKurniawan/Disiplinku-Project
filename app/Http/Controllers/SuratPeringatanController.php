<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\AturanSanksiPoin;
use App\Models\AturanSp;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\PengaturanSekolah;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\SuratPeringatan;
use App\Services\HitungSpService;
use App\Services\NomorSuratService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuratPeringatanController extends Controller
{
    public function __construct(
        public NomorSuratService $nomorSuratService,
        public HitungSpService $hitungSpService,
    ) {}

    /**
     * Daftar riwayat Surat Peringatan (SP1, SP2, SP3) & Antrean kandidat memenuhi syarat (v_perlu_sp & v_perlu_sanksi_poin).
     */
    public function index(Request $request): View
    {
        $konteks = $this->konteksPeran($request);
        $daftarSemester = Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
        $semesterAktif = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();

        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));
        $semesterTerpilih = $daftarSemester->firstWhere('id', $semesterId) ?? $semesterAktif;
        $tahunAjaran = $request->string('tahun_ajaran')->trim()->value()
            ?: ($semesterTerpilih?->tahun_ajaran ?? '');

        $daftarKelas = $this->daftarKelasSesuaiPeran($konteks['isWaliKelas'], $request->user()->guru_id, $tahunAjaran);
        $kelasIdsBinaan = $konteks['isWaliKelas'] ? $daftarKelas->pluck('id')->all() : null;

        $kelasId = $request->integer('kelas_id');
        if ($konteks['isWaliKelas'] && $kelasId > 0 && ! in_array($kelasId, $kelasIdsBinaan ?? [], true)) {
            $kelasId = 0;
        }

        $jalur = $request->string('jalur')->trim()->value();
        $tingkatSp = $request->integer('tingkat_sp');
        $status = $request->string('status')->trim()->value();
        $kataKunci = $request->string('q')->trim()->value();
        $tab = $request->string('tab')->trim()->value() ?: 'riwayat';

        $kandidatAlfa = $semesterId > 0
            ? $this->hitungSpService->daftarKandidatAlfa($semesterId, $kelasIdsBinaan, $kelasId)
            : collect();

        $kandidatPoin = $tahunAjaran !== ''
            ? $this->hitungSpService->daftarKandidatPoin($tahunAjaran, $kelasIdsBinaan, $kelasId)
            : collect();

        $queryRiwayat = SuratPeringatan::query()
            ->with(['siswa', 'kelas.waliKelas', 'semester', 'mapel', 'aturanSp', 'aturanSanksiPoin', 'pembuat'])
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->when($kelasId > 0, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($jalur !== '', fn ($q) => $q->where('jalur', $jalur))
            ->when($tingkatSp > 0, fn ($q) => $q->where('tingkat_sp', $tingkatSp))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($kataKunci !== '', function ($q) use ($kataKunci): void {
                $q->where(function ($sub) use ($kataKunci): void {
                    $sub->where('nomor_surat', 'like', "%{$kataKunci}%")
                        ->orWhereHas('siswa', function ($sq) use ($kataKunci): void {
                            $sq->where('nama_siswa', 'like', "%{$kataKunci}%")
                                ->orWhere('nis', 'like', "%{$kataKunci}%");
                        });
                });
            });

        if ($konteks['isWaliKelas']) {
            if (empty($kelasIdsBinaan)) {
                $queryRiwayat->whereRaw('1 = 0');
            } else {
                $queryRiwayat->whereIn('kelas_id', $kelasIdsBinaan);
            }
        }

        $daftarSurat = $queryRiwayat
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('surat-peringatan.index', [
            'konteks' => $konteks,
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterId,
            'tahunAjaran' => $tahunAjaran,
            'daftarKelas' => $daftarKelas,
            'kelasId' => $kelasId,
            'jalur' => $jalur,
            'tingkatSp' => $tingkatSp,
            'status' => $status,
            'kataKunci' => $kataKunci,
            'tab' => $tab,
            'kandidatAlfa' => $kandidatAlfa,
            'kandidatPoin' => $kandidatPoin,
            'daftarSurat' => $daftarSurat,
        ]);
    }

    /**
     * Form penerbitan Surat Peringatan (SP1, SP2, SP3) dari jalur ketidakhadiran Alfa maupun akumulasi poin sanksi.
     */
    public function create(Request $request): View
    {
        $konteks = $this->konteksPeran($request);
        $semesterAktif = Semester::query()->where('aktif', true)->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));
        $semesterTerpilih = Semester::query()->find($semesterId) ?? $semesterAktif;
        $tahunAjaran = $request->string('tahun_ajaran')->trim()->value()
            ?: ($semesterTerpilih?->tahun_ajaran ?? '');

        $daftarKelas = $this->daftarKelasSesuaiPeran($konteks['isWaliKelas'], $request->user()->guru_id, $tahunAjaran);
        $kelasIdsBinaan = $konteks['isWaliKelas'] ? $daftarKelas->pluck('id')->all() : null;
        $filterKelasId = $request->integer('kelas_id');
        if ($konteks['isWaliKelas'] && $filterKelasId > 0 && ! in_array($filterKelasId, $kelasIdsBinaan ?? [], true)) {
            $filterKelasId = 0;
        }

        $jalur = in_array($request->string('jalur')->value(), ['alfa', 'poin'], true)
            ? $request->string('jalur')->value()
            : 'alfa';

        $kandidatAlfa = $semesterId > 0
            ? $this->hitungSpService->daftarKandidatAlfa($semesterId, $kelasIdsBinaan, $filterKelasId)
            : collect();

        $kandidatPoin = $tahunAjaran !== ''
            ? $this->hitungSpService->daftarKandidatPoin($tahunAjaran, $kelasIdsBinaan, $filterKelasId)
            : collect();

        $prefillSiswaId = $request->integer('siswa_id');
        $prefillMapelId = $request->integer('mapel_id');
        $prefillKandidat = null;

        if ($jalur === 'alfa' && $prefillSiswaId > 0 && $prefillMapelId > 0) {
            $prefillKandidat = $kandidatAlfa->first(
                fn ($row) => (int) $row->siswa_id === $prefillSiswaId && (int) $row->mapel_id === $prefillMapelId
            );
        } elseif ($jalur === 'poin' && $prefillSiswaId > 0) {
            $prefillKandidat = $kandidatPoin->first(
                fn ($row) => (int) $row->siswa_id === $prefillSiswaId
            );
        }

        $estimasiNomor = $this->nomorSuratService->previewBerikutnya(NomorSuratService::JENIS_SP);

        return view('surat-peringatan.create', [
            'konteks' => $konteks,
            'semesterTerpilih' => $semesterTerpilih,
            'semesterId' => $semesterId,
            'tahunAjaran' => $tahunAjaran,
            'daftarKelas' => $daftarKelas,
            'filterKelasId' => $filterKelasId,
            'jalur' => $jalur,
            'kandidatAlfa' => $kandidatAlfa,
            'kandidatPoin' => $kandidatPoin,
            'prefillKandidat' => $prefillKandidat,
            'daftarAturanSp' => AturanSp::query()->aktif()->orderBy('tingkat_sp')->get(),
            'daftarAturanPoin' => AturanSanksiPoin::query()->aktif()->orderBy('batas_poin')->get(),
            'estimasiNomor' => $estimasiNomor,
        ]);
    }

    /**
     * Simpan penerbitan Surat Peringatan baru dengan penomoran atomik & log aktivitas.
     */
    public function store(Request $request): RedirectResponse
    {
        $konteks = $this->konteksPeran($request);

        $tervalidasi = $request->validate([
            'jalur' => ['required', Rule::in(['alfa', 'poin'])],
            'kandidat_key' => ['required', 'string'],
            'tingkat_sp' => ['nullable', 'integer', 'between:1,3'],
            'tanggal_terbit' => ['required', 'date'],
            'alasan_ringkas' => ['required', 'string', 'max:2000'],
            'catatan_internal' => ['nullable', 'string', 'max:2000'],
            'perlu_materai' => ['nullable', 'boolean'],
            'skorsing_mulai' => ['nullable', 'date'],
            'skorsing_selesai' => ['nullable', 'date', 'after_or_equal:skorsing_mulai'],
            'status' => ['required', Rule::in(array_keys(SuratPeringatan::STATUS_PELACAKAN))],
        ], [
            'kandidat_key.required' => 'Pilih siswa yang memenuhi syarat penerbitan Surat Peringatan.',
            'alasan_ringkas.required' => 'Uraian ringkas pelanggaran/ketidakhadiran wajib diisi untuk dicetak pada isi surat.',
            'skorsing_selesai.after_or_equal' => 'Tanggal selesai skorsing harus sama atau setelah tanggal mulai skorsing.',
        ]);

        $semesterAktif = Semester::query()->where('aktif', true)->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        if ($tervalidasi['jalur'] === 'alfa') {
            $bagian = explode(':', $tervalidasi['kandidat_key']);
            if (count($bagian) !== 3) {
                return back()->withInput()->with('error', 'Format pilihan kandidat Jalur Alfa tidak valid.');
            }

            [$siswaId, $mapelId, $semesterId] = array_map('intval', $bagian);
            $dataKandidat = $this->hitungSpService->evaluasiAlfaPerMapel($siswaId, $mapelId, $semesterId);

            if ($dataKandidat === null) {
                return back()->withInput()->with('error', 'Siswa tersebut sudah diterbitkan SP untuk tingkat ini atau tidak lagi memenuhi syarat di v_perlu_sp.');
            }

            $this->pastikanBolehAksesKelas($request, (int) $dataKandidat->kelas_id, $konteks);

            $tingkatSp = (int) ($tervalidasi['tingkat_sp'] ?: $dataKandidat->tingkat_sp);

            $surat = DB::transaction(function () use ($request, $tervalidasi, $dataKandidat, $tingkatSp): ?SuratPeringatan {
                DB::table('siswa')->where('id', (int) $dataKandidat->siswa_id)->lockForUpdate()->first();

                $sudahAda = SuratPeringatan::query()
                    ->where('jalur', 'alfa')
                    ->where('siswa_id', (int) $dataKandidat->siswa_id)
                    ->where('mapel_id', (int) $dataKandidat->mapel_id)
                    ->where('semester_id', (int) $dataKandidat->semester_id)
                    ->where('status', '!=', 'dibatalkan')
                    ->whereRaw('COALESCE(tingkat_sp, 0) >= ?', [$tingkatSp])
                    ->exists();

                if ($sudahAda) {
                    return null;
                }

                $nomorSurat = $this->nomorSuratService->generate(
                    NomorSuratService::JENIS_SP,
                    $tervalidasi['tanggal_terbit']
                );

                $sp = SuratPeringatan::query()->create([
                    'nomor_surat' => $nomorSurat,
                    'jalur' => 'alfa',
                    'siswa_id' => (int) $dataKandidat->siswa_id,
                    'kelas_id' => (int) $dataKandidat->kelas_id,
                    'semester_id' => (int) $dataKandidat->semester_id,
                    'tahun_ajaran' => (string) $dataKandidat->tahun_ajaran,
                    'mapel_id' => (int) $dataKandidat->mapel_id,
                    'aturan_sp_id' => (int) $dataKandidat->aturan_sp_id,
                    'aturan_sanksi_poin_id' => null,
                    'tingkat_sp' => $tingkatSp,
                    'jumlah_alfa_saat_terbit' => (int) $dataKandidat->total_alfa,
                    'total_poin_saat_terbit' => null,
                    'tanggal_terbit' => $tervalidasi['tanggal_terbit'],
                    'alasan_ringkas' => $tervalidasi['alasan_ringkas'],
                    'catatan_internal' => $tervalidasi['catatan_internal'] ?? null,
                    'perlu_materai' => $request->boolean('perlu_materai'),
                    'skorsing_mulai' => $tervalidasi['skorsing_mulai'] ?? null,
                    'skorsing_selesai' => $tervalidasi['skorsing_selesai'] ?? null,
                    'status' => $tervalidasi['status'],
                    'dibuat_oleh' => $request->user()->id,
                ]);

                LogAktivitas::catat(
                    aksi: 'terbitkan_sp',
                    modul: 'surat_peringatan',
                    deskripsi: "Menerbitkan SP {$tingkatSp} Jalur Alfa ({$sp->nomor_surat}) untuk {$dataKandidat->nama_siswa} ({$dataKandidat->nama_kelas}) pada mapel {$dataKandidat->nama_mapel}.",
                    tabelReferensi: 'surat_peringatan',
                    referensiId: $sp->id,
                    dataBaru: [
                        'nomor_surat' => $sp->nomor_surat,
                        'jalur' => 'alfa',
                        'siswa_id' => $sp->siswa_id,
                        'mapel_id' => $sp->mapel_id,
                        'tingkat_sp' => $sp->tingkat_sp,
                        'jumlah_alfa' => $sp->jumlah_alfa_saat_terbit,
                        'status' => $sp->status,
                    ],
                    request: $request,
                );

                return $sp;
            });

            if ($surat === null) {
                return back()->withInput()->with('error', 'Surat Peringatan untuk siswa, mapel, dan tingkat ini sudah diterbitkan (mencegah penerbitan ganda).');
            }
        } else {
            $bagian = explode('|', $tervalidasi['kandidat_key']);
            if (count($bagian) !== 2) {
                return back()->withInput()->with('error', 'Format pilihan kandidat Jalur Poin tidak valid.');
            }

            $siswaId = (int) $bagian[0];
            $tahunAjaran = trim($bagian[1]);
            $dataKandidat = $this->hitungSpService->evaluasiPoinTahunan($siswaId, $tahunAjaran);

            if ($dataKandidat === null) {
                return back()->withInput()->with('error', 'Siswa tersebut sudah diterbitkan sanksi/SP untuk jenjang ini atau tidak lagi memenuhi syarat di v_perlu_sanksi_poin.');
            }

            $this->pastikanBolehAksesKelas($request, (int) $dataKandidat->kelas_id, $konteks);

            $penanggungJawab = AturanSanksiPoin::query()
                ->whereKey((int) $dataKandidat->aturan_sanksi_poin_id)
                ->value('penanggung_jawab');
            if (in_array($penanggungJawab, ['bk', 'kepala_sekolah'], true) && ! $request->user()->hasRole('bk')) {
                abort(403, 'Jenjang sanksi poin ini hanya dapat diterbitkan oleh Guru BK.');
            }

            $tingkatSpDefault = $dataKandidat->tingkat_sp !== null
                ? (int) $dataKandidat->tingkat_sp
                : null;
            $tingkatSp = ! empty($tervalidasi['tingkat_sp'])
                ? (int) $tervalidasi['tingkat_sp']
                : $tingkatSpDefault;
            $perluMaterai = $request->has('perlu_materai')
                ? $request->boolean('perlu_materai')
                : (bool) $dataKandidat->perlu_materai;

            $semesterReferensi = Semester::query()
                ->where('tahun_ajaran', $tahunAjaran)
                ->orderByDesc('aktif')
                ->orderByDesc('semester')
                ->first() ?? $semesterAktif;

            $surat = DB::transaction(function () use ($request, $tervalidasi, $dataKandidat, $tingkatSp, $perluMaterai, $semesterReferensi): ?SuratPeringatan {
                DB::table('siswa')->where('id', (int) $dataKandidat->siswa_id)->lockForUpdate()->first();

                $sudahAda = DB::table('surat_peringatan as sp')
                    ->leftJoin('aturan_sanksi_poin as asp_issued', 'asp_issued.id', '=', 'sp.aturan_sanksi_poin_id')
                    ->where('sp.jalur', 'poin')
                    ->where('sp.siswa_id', (int) $dataKandidat->siswa_id)
                    ->where('sp.tahun_ajaran', (string) $dataKandidat->tahun_ajaran)
                    ->where('sp.status', '!=', 'dibatalkan')
                    ->where(function ($q) use ($dataKandidat): void {
                        $q->where('sp.aturan_sanksi_poin_id', (int) $dataKandidat->aturan_sanksi_poin_id)
                            ->orWhereRaw('COALESCE(asp_issued.jenjang, 0) >= ?', [(int) $dataKandidat->jenjang])
                            ->orWhereRaw('COALESCE(asp_issued.batas_poin, 0) >= ?', [(int) $dataKandidat->batas_poin]);
                        if ($dataKandidat->tingkat_sp !== null) {
                            $q->orWhereRaw('COALESCE(sp.tingkat_sp, 0) >= ?', [(int) $dataKandidat->tingkat_sp]);
                        }
                    })
                    ->exists();

                if ($sudahAda) {
                    return null;
                }

                $nomorSurat = $this->nomorSuratService->generate(
                    NomorSuratService::JENIS_SP,
                    $tervalidasi['tanggal_terbit']
                );

                $sp = SuratPeringatan::query()->create([
                    'nomor_surat' => $nomorSurat,
                    'jalur' => 'poin',
                    'siswa_id' => (int) $dataKandidat->siswa_id,
                    'kelas_id' => (int) $dataKandidat->kelas_id,
                    'semester_id' => $semesterReferensi?->id,
                    'tahun_ajaran' => (string) $dataKandidat->tahun_ajaran,
                    'mapel_id' => null,
                    'aturan_sp_id' => null,
                    'aturan_sanksi_poin_id' => (int) $dataKandidat->aturan_sanksi_poin_id,
                    'tingkat_sp' => $tingkatSp,
                    'jumlah_alfa_saat_terbit' => null,
                    'total_poin_saat_terbit' => (int) $dataKandidat->total_poin,
                    'tanggal_terbit' => $tervalidasi['tanggal_terbit'],
                    'alasan_ringkas' => $tervalidasi['alasan_ringkas'],
                    'catatan_internal' => $tervalidasi['catatan_internal'] ?? null,
                    'perlu_materai' => $perluMaterai,
                    'skorsing_mulai' => $tervalidasi['skorsing_mulai'] ?? null,
                    'skorsing_selesai' => $tervalidasi['skorsing_selesai'] ?? null,
                    'status' => $tervalidasi['status'],
                    'dibuat_oleh' => $request->user()->id,
                ]);

                LogAktivitas::catat(
                    aksi: 'terbitkan_sp',
                    modul: 'surat_peringatan',
                    deskripsi: "Menerbitkan ".($tingkatSp !== null ? "SP {$tingkatSp}" : 'Peringatan Tertulis')." Jalur Poin ({$sp->nomor_surat}) untuk {$dataKandidat->nama_siswa} ({$dataKandidat->nama_kelas}) dengan akumulasi {$dataKandidat->total_poin} poin.",
                    tabelReferensi: 'surat_peringatan',
                    referensiId: $sp->id,
                    dataBaru: [
                        'nomor_surat' => $sp->nomor_surat,
                        'jalur' => 'poin',
                        'siswa_id' => $sp->siswa_id,
                        'aturan_sanksi_poin_id' => $sp->aturan_sanksi_poin_id,
                        'tingkat_sp' => $sp->tingkat_sp,
                        'total_poin' => $sp->total_poin_saat_terbit,
                        'status' => $sp->status,
                    ],
                    request: $request,
                );

                return $sp;
            });

            if ($surat === null) {
                return back()->withInput()->with('error', 'Sanksi/SP untuk siswa dan jenjang poin ini sudah diterbitkan (mencegah penerbitan ganda).');
            }
        }

        return redirect()
            ->route($konteks['prefixRute'].'.surat-peringatan.show', $surat)
            ->with('success', "Surat Peringatan {$surat->nomor_surat} berhasil diterbitkan.");
    }

    /**
     * Halaman detail Surat Peringatan, pelacakan status, dan tombol cetak PDF resmi.
     */
    public function show(Request $request, SuratPeringatan $suratPeringatan): View
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKelas($request, $suratPeringatan->kelas_id, $konteks);

        $suratPeringatan->load([
            'siswa',
            'kelas.waliKelas',
            'semester',
            'mapel',
            'aturanSp',
            'aturanSanksiPoin',
            'pembuat',
            'penyetuju',
            'suratPanggilan' => fn ($q) => $q->orderByDesc('tanggal_pertemuan'),
        ]);

        return view('surat-peringatan.show', [
            'konteks' => $konteks,
            'surat' => $suratPeringatan,
            'opsiStatusPelacakan' => SuratPeringatan::STATUS_PELACAKAN,
        ]);
    }

    /**
     * Perbarui status pelacakan Surat Peringatan (Diterbitkan / Diserahkan ke Orang Tua / Ditandatangani).
     */
    public function updateStatus(Request $request, SuratPeringatan $suratPeringatan): RedirectResponse
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKelas($request, $suratPeringatan->kelas_id, $konteks);

        $tervalidasi = $request->validate([
            'status' => ['required', Rule::in(['diterbitkan', 'diserahkan', 'ditandatangani', 'dibatalkan'])],
            'catatan_internal' => ['nullable', 'string', 'max:2000'],
        ]);

        $statusLama = $suratPeringatan->status;
        $labelLama = $suratPeringatan->labelStatus();

        $payloadUpdate = [
            'status' => $tervalidasi['status'],
        ];

        if ($request->filled('catatan_internal')) {
            $payloadUpdate['catatan_internal'] = $tervalidasi['catatan_internal'];
        }

        $suratPeringatan->update($payloadUpdate);
        $labelBaru = $suratPeringatan->fresh()->labelStatus();

        LogAktivitas::catat(
            aksi: 'ubah_status_sp',
            modul: 'surat_peringatan',
            deskripsi: "Memperbarui status pelacakan SP {$suratPeringatan->nomor_surat} dari '{$labelLama}' menjadi '{$labelBaru}'.",
            tabelReferensi: 'surat_peringatan',
            referensiId: $suratPeringatan->id,
            dataLama: ['status' => $statusLama],
            dataBaru: ['status' => $tervalidasi['status']],
            request: $request,
        );

        return back()->with('success', "Status Surat Peringatan berhasil diperbarui menjadi: {$labelBaru}.");
    }

    /**
     * Cetak / stream PDF resmi Surat Peringatan menggunakan DomPDF.
     */
    public function cetakPdf(Request $request, SuratPeringatan $suratPeringatan): Response
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKelas($request, $suratPeringatan->kelas_id, $konteks);

        $suratPeringatan->load([
            'siswa',
            'kelas.waliKelas',
            'semester',
            'mapel',
            'aturanSp',
            'aturanSanksiPoin',
            'pembuat.guru',
        ]);

        $pengaturan = PengaturanSekolah::query()->first() ?? new PengaturanSekolah;

        $pdf = Pdf::loadView('pdf.surat-peringatan', [
            'surat' => $suratPeringatan,
            'pengaturan' => $pengaturan,
            'logoKabupatenBase64' => $this->muatLogoBase64($pengaturan->logo_kabupaten_path),
            'logoSekolahBase64' => $this->muatLogoBase64($pengaturan->logo_sekolah_path),
        ])->setPaper([0, 0, 609.45, 935.43], 'portrait');

        $namaFile = 'SP'.($suratPeringatan->tingkat_sp ?: '').'-'.str_replace(['/', '\\', ' '], '-', $suratPeringatan->nomor_surat).'.pdf';

        if ($request->boolean('unduh')) {
            return $pdf->download($namaFile);
        }

        return $pdf->stream($namaFile);
    }

    /**
     * @return array{isWaliKelas: bool, prefixRute: string, labelPeran: string}
     */
    private function konteksPeran(Request $request): array
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $isWaliKelas = ! $user->hasRole('bk') && $user->hasRole('wali_kelas');
        $prefixRute = ($request->routeIs('wali-kelas.*') && $user->hasRole('wali_kelas'))
            ? 'wali-kelas'
            : ($user->hasRole('bk') ? 'bk' : 'wali-kelas');

        return [
            'isWaliKelas' => $isWaliKelas,
            'prefixRute' => $prefixRute,
            'labelPeran' => $user->rolesSummaryLabel(' • '),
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

    /**
     * @param  array{isWaliKelas: bool, prefixRute: string, labelPeran: string}  $konteks
     */
    private function pastikanBolehAksesKelas(Request $request, ?int $kelasId, array $konteks): void
    {
        if (! $konteks['isWaliKelas']) {
            return;
        }

        $guruId = $request->user()->guru_id;
        if ($guruId === null || $kelasId === null) {
            abort(403, 'Anda hanya dapat mengelola Surat Peringatan untuk siswa kelas binaan Anda.');
        }

        $milikBinaan = Kelas::query()
            ->where('id', $kelasId)
            ->where('wali_kelas_id', $guruId)
            ->exists();

        abort_unless($milikBinaan, 403, 'Anda hanya berwenang mengelola Surat Peringatan untuk siswa pada kelas binaan Anda.');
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
