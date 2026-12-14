<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\Kasus;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\PengaturanSekolah;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\SuratPanggilan;
use App\Models\SuratPeringatan;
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

class SuratPanggilanController extends Controller
{
    public function __construct(
        public NomorSuratService $nomorSuratService,
    ) {}

    /**
     * Daftar riwayat Surat Panggilan Orang Tua / Wali Siswa.
     */
    public function index(Request $request): View
    {
        $konteks = $this->konteksPeran($request);
        $daftarSemester = Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
        $semesterAktif = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();

        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));
        $semesterTerpilih = $daftarSemester->firstWhere('id', $semesterId) ?? $semesterAktif;
        $tahunAjaran = $semesterTerpilih?->tahun_ajaran ?? '';

        $daftarKelas = $this->daftarKelasSesuaiPeran($konteks['isWaliKelas'], $request->user()->guru_id, $tahunAjaran);
        $kelasIdsBinaan = $konteks['isWaliKelas'] ? $daftarKelas->pluck('id')->all() : null;

        $kelasId = $request->integer('kelas_id');
        if ($konteks['isWaliKelas'] && $kelasId > 0 && ! in_array($kelasId, $kelasIdsBinaan ?? [], true)) {
            $kelasId = 0;
        }

        $status = $request->string('status')->trim()->value();
        $kataKunci = $request->string('q')->trim()->value();

        $query = SuratPanggilan::query()
            ->with(['siswa', 'kelas.waliKelas', 'semester', 'suratPeringatan', 'pembuat'])
            ->when($semesterId > 0, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($kelasId > 0, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($kataKunci !== '', function ($q) use ($kataKunci): void {
                $q->where(function ($sub) use ($kataKunci): void {
                    $sub->where('nomor_surat', 'like', "%{$kataKunci}%")
                        ->orWhere('keperluan_umum', 'like', "%{$kataKunci}%")
                        ->orWhere('menghadap_kepada', 'like', "%{$kataKunci}%")
                        ->orWhereHas('siswa', function ($sq) use ($kataKunci): void {
                            $sq->where('nama_siswa', 'like', "%{$kataKunci}%")
                                ->orWhere('nis', 'like', "%{$kataKunci}%");
                        });
                });
            });

        if ($konteks['isWaliKelas']) {
            if (empty($kelasIdsBinaan)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('kelas_id', $kelasIdsBinaan);
            }
        }

        $daftarPanggilan = $query
            ->orderByDesc('tanggal_pertemuan')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('surat-panggilan.index', [
            'konteks' => $konteks,
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterId,
            'daftarKelas' => $daftarKelas,
            'kelasId' => $kelasId,
            'status' => $status,
            'kataKunci' => $kataKunci,
            'daftarPanggilan' => $daftarPanggilan,
        ]);
    }

    /**
     * Form penerbitan Surat Panggilan Orang Tua / Wali Siswa.
     */
    public function create(Request $request): View
    {
        $konteks = $this->konteksPeran($request);
        $semesterAktif = Semester::query()->where('aktif', true)->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $tahunAjaran = $semesterAktif?->tahun_ajaran ?? '';
        $daftarKelas = $this->daftarKelasSesuaiPeran($konteks['isWaliKelas'], $request->user()->guru_id, $tahunAjaran);
        $kelasIdsBinaan = $konteks['isWaliKelas'] ? $daftarKelas->pluck('id')->all() : null;

        $daftarSiswa = Siswa::query()
            ->where('status_siswa', 'aktif')
            ->when($konteks['isWaliKelas'], function ($q) use ($kelasIdsBinaan, $tahunAjaran): void {
                if (empty($kelasIdsBinaan)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereHas('anggotaKelas', function ($ak) use ($kelasIdsBinaan, $tahunAjaran): void {
                        $ak->whereIn('kelas_id', $kelasIdsBinaan)
                            ->where('aktif', true)
                            ->when($tahunAjaran !== '', fn ($sub) => $sub->where('tahun_ajaran', $tahunAjaran));
                    });
                }
            })
            ->with(['anggotaKelas' => function ($q) use ($tahunAjaran): void {
                $q->where('aktif', true)
                    ->when($tahunAjaran !== '', fn ($sub) => $sub->where('tahun_ajaran', $tahunAjaran))
                    ->with('kelas.waliKelas');
            }])
            ->orderBy('nama_siswa')
            ->get()
            ->map(function (Siswa $siswa): array {
                $anggota = $siswa->anggotaKelas->first();

                return [
                    'id' => $siswa->id,
                    'nis' => $siswa->nis,
                    'nama_siswa' => $siswa->nama_siswa,
                    'nama_ortu' => $siswa->nama_ortu ?: 'Orang Tua / Wali',
                    'kelas_id' => $anggota?->kelas_id,
                    'nama_kelas' => $anggota?->kelas?->nama_kelas ?? 'Belum ditempatkan',
                    'nama_wali_kelas' => $anggota?->kelas?->waliKelas?->nama_lengkap,
                ];
            });

        $suratPeringatanTerkait = null;
        if ($request->filled('surat_peringatan_id')) {
            $sp = SuratPeringatan::query()->with(['siswa', 'kelas'])->find($request->integer('surat_peringatan_id'));
            if ($sp !== null) {
                $this->pastikanBolehAksesKelas($request, $sp->kelas_id, $konteks);
                $suratPeringatanTerkait = $sp;
            }
        }

        $kasusTerkait = null;
        if ($request->filled('kasus_id')) {
            $kasusTerkait = Kasus::query()->find($request->integer('kasus_id'));
        }

        $prefillSiswaId = $request->integer('siswa_id') ?: ($suratPeringatanTerkait?->siswa_id ?? 0);

        $daftarPejabat = $this->susunPilihanPejabat($request);
        $estimasiNomor = $this->nomorSuratService->previewBerikutnya(NomorSuratService::JENIS_PANGGILAN);

        return view('surat-panggilan.create', [
            'konteks' => $konteks,
            'semesterAktif' => $semesterAktif,
            'daftarSiswa' => $daftarSiswa,
            'prefillSiswaId' => $prefillSiswaId,
            'suratPeringatanTerkait' => $suratPeringatanTerkait,
            'kasusTerkait' => $kasusTerkait,
            'daftarPejabat' => $daftarPejabat,
            'estimasiNomor' => $estimasiNomor,
        ]);
    }

    /**
     * Simpan penerbitan Surat Panggilan Orang Tua baru dengan nomor urut otomatis & log aktivitas.
     */
    public function store(Request $request): RedirectResponse
    {
        $konteks = $this->konteksPeran($request);
        $semesterAktif = Semester::query()->where('aktif', true)->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        if ($semesterAktif === null) {
            return back()->withInput()->with('error', 'Semester aktif belum dikonfigurasi. Hubungi Administrator.');
        }

        $tervalidasi = $request->validate([
            'siswa_id' => ['required', 'integer', 'exists:siswa,id'],
            'surat_peringatan_id' => ['nullable', 'integer', 'exists:surat_peringatan,id'],
            'kasus_id' => ['nullable', 'integer', 'exists:kasus,id'],
            'tanggal_surat' => ['required', 'date'],
            'tanggal_pertemuan' => ['required', 'date', 'after_or_equal:tanggal_surat'],
            'jam_pertemuan' => ['required', 'string', 'max:30'],
            'tempat_pertemuan' => ['required', 'string', 'max:150'],
            'keperluan_umum' => ['required', 'string', 'max:255'],
            'menghadap_kepada' => ['required', 'string', 'max:150'],
            'catatan_internal' => ['nullable', 'string', 'max:2000'],
        ], [
            'siswa_id.required' => 'Pilih siswa yang orang tua/walinya akan dipanggil.',
            'tanggal_pertemuan.after_or_equal' => 'Tanggal pertemuan harus sama dengan atau setelah tanggal terbit surat.',
            'jam_pertemuan.required' => 'Waktu pertemuan wajib diisi (misal: 09.00 WIB s.d. Selesai).',
            'menghadap_kepada.required' => 'Pejabat sekolah yang menemui wajib diisi.',
        ]);

        $siswa = Siswa::query()->findOrFail($tervalidasi['siswa_id']);

        $anggotaAktif = AnggotaKelas::query()
            ->where('siswa_id', $siswa->id)
            ->where('tahun_ajaran', $semesterAktif->tahun_ajaran)
            ->where('aktif', true)
            ->first()
            ?? AnggotaKelas::query()
                ->where('siswa_id', $siswa->id)
                ->where('aktif', true)
                ->latest('id')
                ->first();

        $kelasId = $anggotaAktif?->kelas_id;
        $this->pastikanBolehAksesKelas($request, $kelasId, $konteks);

        $panggilan = DB::transaction(function () use ($request, $tervalidasi, $semesterAktif, $siswa, $kelasId): SuratPanggilan {
            $nomorSurat = $this->nomorSuratService->generate(
                NomorSuratService::JENIS_PANGGILAN,
                $tervalidasi['tanggal_surat']
            );

            $surat = SuratPanggilan::query()->create([
                'nomor_surat' => $nomorSurat,
                'siswa_id' => $siswa->id,
                'kelas_id' => $kelasId,
                'semester_id' => $semesterAktif->id,
                'surat_peringatan_id' => $tervalidasi['surat_peringatan_id'] ?? null,
                'kasus_id' => $tervalidasi['kasus_id'] ?? null,
                'tanggal_surat' => $tervalidasi['tanggal_surat'],
                'tanggal_pertemuan' => $tervalidasi['tanggal_pertemuan'],
                'jam_pertemuan' => $tervalidasi['jam_pertemuan'],
                'tempat_pertemuan' => $tervalidasi['tempat_pertemuan'],
                'keperluan_umum' => $tervalidasi['keperluan_umum'],
                'menghadap_kepada' => $tervalidasi['menghadap_kepada'],
                'catatan_internal' => $tervalidasi['catatan_internal'] ?? null,
                'status' => 'diterbitkan',
                'dibuat_oleh' => $request->user()->id,
            ]);

            LogAktivitas::catat(
                aksi: 'terbitkan_panggilan',
                modul: 'surat_panggilan',
                deskripsi: "Menerbitkan Surat Panggilan Orang Tua ({$surat->nomor_surat}) untuk wali dari {$siswa->nama_siswa} pada tanggal {$tervalidasi['tanggal_pertemuan']}.",
                tabelReferensi: 'surat_panggilan',
                referensiId: $surat->id,
                dataBaru: [
                    'nomor_surat' => $surat->nomor_surat,
                    'siswa_id' => $surat->siswa_id,
                    'tanggal_pertemuan' => $tervalidasi['tanggal_pertemuan'],
                    'jam_pertemuan' => $surat->jam_pertemuan,
                    'menghadap_kepada' => $surat->menghadap_kepada,
                ],
                request: $request,
            );

            return $surat;
        });

        return redirect()
            ->route($konteks['prefixRute'].'.surat-panggilan.show', $panggilan)
            ->with('success', "Surat Panggilan Orang Tua {$panggilan->nomor_surat} berhasil diterbitkan.");
    }

    /**
     * Detail Surat Panggilan Orang Tua, pencatatan hasil kehadiran, dan tombol cetak PDF resmi.
     */
    public function show(Request $request, SuratPanggilan $suratPanggilan): View
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKelas($request, $suratPanggilan->kelas_id, $konteks);

        $suratPanggilan->load([
            'siswa',
            'kelas.waliKelas',
            'semester',
            'suratPeringatan',
            'kasus.jenisPelanggaran',
            'pembuat',
        ]);

        return view('surat-panggilan.show', [
            'konteks' => $konteks,
            'panggilan' => $suratPanggilan,
            'opsiStatus' => [
                'diterbitkan' => 'Diterbitkan',
                'hadir' => 'Orang Tua Hadir',
                'tidak_hadir' => 'Tidak Hadir',
                'dijadwalkan_ulang' => 'Dijadwalkan Ulang',
                'dibatalkan' => 'Dibatalkan',
            ],
        ]);
    }

    /**
     * Perbarui status kehadiran panggilan & catatan hasil pertemuan orang tua.
     */
    public function updateStatus(Request $request, SuratPanggilan $suratPanggilan): RedirectResponse
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKelas($request, $suratPanggilan->kelas_id, $konteks);

        $tervalidasi = $request->validate([
            'status' => ['required', Rule::in(['diterbitkan', 'hadir', 'tidak_hadir', 'dijadwalkan_ulang', 'dibatalkan'])],
            'hasil_pertemuan' => ['nullable', 'string', 'max:3000'],
        ]);

        $statusLama = $suratPanggilan->status;
        $suratPanggilan->update([
            'status' => $tervalidasi['status'],
            'hasil_pertemuan' => $tervalidasi['hasil_pertemuan'] ?? $suratPanggilan->hasil_pertemuan,
        ]);

        LogAktivitas::catat(
            aksi: 'ubah_status_panggilan',
            modul: 'surat_panggilan',
            deskripsi: "Memperbarui status Surat Panggilan {$suratPanggilan->nomor_surat} dari '{$statusLama}' menjadi '{$tervalidasi['status']}'.",
            tabelReferensi: 'surat_panggilan',
            referensiId: $suratPanggilan->id,
            dataLama: ['status' => $statusLama],
            dataBaru: [
                'status' => $tervalidasi['status'],
                'hasil_pertemuan' => $tervalidasi['hasil_pertemuan'] ?? null,
            ],
            request: $request,
        );

        return back()->with('success', 'Status dan hasil pertemuan Surat Panggilan berhasil diperbarui.');
    }

    /**
     * Cetak / stream PDF resmi Surat Panggilan Orang Tua (TANPA catatan_internal, uraian kasus, atau nama mapel).
     */
    public function cetakPdf(Request $request, SuratPanggilan $suratPanggilan): Response
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKelas($request, $suratPanggilan->kelas_id, $konteks);

        $suratPanggilan->load([
            'siswa',
            'kelas.waliKelas',
            'semester',
            'pembuat.guru',
        ]);

        $pengaturan = PengaturanSekolah::query()->first() ?? new PengaturanSekolah;

        $pdf = Pdf::loadView('pdf.surat-panggilan', [
            'panggilan' => $suratPanggilan,
            'pengaturan' => $pengaturan,
            'logoKabupatenBase64' => $this->muatLogoBase64($pengaturan->logo_kabupaten_path),
            'logoSekolahBase64' => $this->muatLogoBase64($pengaturan->logo_sekolah_path),
        ])->setPaper([0, 0, 609.45, 935.43], 'portrait');

        $namaFile = 'Panggilan-Ortu-'.str_replace(['/', '\\', ' '], '-', $suratPanggilan->nomor_surat).'.pdf';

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
            abort(403, 'Anda hanya berwenang mengelola Surat Panggilan untuk siswa kelas binaan Anda.');
        }

        $milikBinaan = Kelas::query()
            ->where('id', $kelasId)
            ->where('wali_kelas_id', $guruId)
            ->exists();

        abort_unless($milikBinaan, 403, 'Anda hanya berwenang mengelola Surat Panggilan untuk siswa pada kelas binaan Anda.');
    }

    /**
     * Daftar saran pejabat sekolah yang menemui orang tua/wali siswa.
     *
     * @return array<int, string>
     */
    private function susunPilihanPejabat(Request $request): array
    {
        $user = $request->user();
        $pengaturan = PengaturanSekolah::query()->first();

        $pilihan = [
            $user->nama_lengkap.' ('.$user->rolesSummaryLabel(' & ').')',
            'Guru BK & Wali Kelas',
            'Guru Bimbingan dan Konseling (BK)',
            'Wali Kelas',
        ];

        if ($pengaturan?->nama_kepala_sekolah) {
            $pilihan[] = $pengaturan->nama_kepala_sekolah.' (Kepala Sekolah)';
        }

        foreach (Guru::query()->where('aktif', true)->orderBy('nama_lengkap')->get() as $guru) {
            $jabatan = $guru->jabatan ? " ({$guru->jabatan})" : '';
            $pilihan[] = $guru->nama_lengkap.$jabatan;
        }

        return array_values(array_unique($pilihan));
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
