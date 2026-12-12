<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\JenisPelanggaran;
use App\Models\Kasus;
use App\Models\KasusSiswa;
use App\Models\Kelas;
use App\Models\LampiranKasus;
use App\Models\LogAktivitas;
use App\Models\Pengampu;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KasusController extends Controller
{
    /**
     * Daftar kasus pelanggaran sesuai peran aktif pengguna.
     */
    public function index(Request $request): View
    {
        $konteks = $this->konteksPeran($request);
        $daftarSemester = Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
        $semesterAktif = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));

        $status = $request->string('status')->trim()->value();
        $lokasi = $request->string('lokasi_kejadian')->trim()->value();
        $kataKunci = $request->string('q')->trim()->value();

        $query = Kasus::query()
            ->with(['jenisPelanggaran', 'pelapor', 'penangan', 'kasusSiswa.siswa', 'kasusSiswa.kelas'])
            ->withCount(['tindakLanjut', 'lampiran'])
            ->when($semesterId > 0, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($lokasi !== '', fn ($q) => $q->where('lokasi_kejadian', $lokasi))
            ->when($kataKunci !== '', function ($q) use ($kataKunci): void {
                $q->where(function ($sub) use ($kataKunci): void {
                    $sub->where('kode_kasus', 'like', "%{$kataKunci}%")
                        ->orWhere('kronologi', 'like', "%{$kataKunci}%")
                        ->orWhereHas('kasusSiswa.siswa', function ($siswaQ) use ($kataKunci): void {
                            $siswaQ->where('nama_siswa', 'like', "%{$kataKunci}%")
                                ->orWhere('nis', 'like', "%{$kataKunci}%");
                        });
                });
            });

        $this->terapkanPembatasanPeran($query, $request, $konteks);

        $daftarKasus = $query
            ->orderByDesc('tanggal_kejadian')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('kasus.index', [
            'konteks' => $konteks,
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterId,
            'status' => $status,
            'lokasi' => $lokasi,
            'kataKunci' => $kataKunci,
            'daftarKasus' => $daftarKasus,
        ]);
    }

    /**
     * Form pencatatan kejadian pelanggaran baru (multi-siswa & unggah bukti).
     */
    public function create(Request $request): View
    {
        $konteks = $this->konteksPeran($request);
        $semesterAktif = Semester::query()->where('aktif', true)->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $daftarPasal = JenisPelanggaran::aktif()
            ->orderBy('kode')
            ->get();

        $tahunAjaran = $semesterAktif?->tahun_ajaran;

        $daftarSiswa = Siswa::query()
            ->where('status_siswa', 'aktif')
            ->with(['anggotaKelas' => function ($q) use ($tahunAjaran): void {
                $q->where('aktif', true)
                    ->when($tahunAjaran, fn ($sub) => $sub->where('tahun_ajaran', $tahunAjaran))
                    ->with('kelas');
            }])
            ->orderBy('nama_siswa')
            ->get()
            ->map(function (Siswa $siswa): array {
                $anggotaAktif = $siswa->anggotaKelas->first();

                return [
                    'id' => $siswa->id,
                    'nis' => $siswa->nis,
                    'nama_siswa' => $siswa->nama_siswa,
                    'kelas_id' => $anggotaAktif?->kelas_id,
                    'nama_kelas' => $anggotaAktif?->kelas?->nama_kelas ?? 'Belum ada kelas',
                ];
            });

        $daftarPengampu = collect();
        if ($semesterAktif && $request->user()->guru_id) {
            $daftarPengampu = Pengampu::query()
                ->with(['kelas', 'mapel'])
                ->where('semester_id', $semesterAktif->id)
                ->where('guru_id', $request->user()->guru_id)
                ->get();
        }

        return view('kasus.create', [
            'konteks' => $konteks,
            'semesterAktif' => $semesterAktif,
            'daftarPasal' => $daftarPasal,
            'daftarSiswa' => $daftarSiswa,
            'daftarPengampu' => $daftarPengampu,
        ]);
    }

    /**
     * Simpan kasus pelanggaran baru beserta multi-siswa dan lampiran bukti.
     */
    public function store(Request $request): RedirectResponse
    {
        $konteks = $this->konteksPeran($request);
        $semesterAktif = Semester::query()->where('aktif', true)->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        if (! $semesterAktif) {
            return back()->withInput()->with('error', 'Semester aktif belum tersedia. Hubungi admin.');
        }

        $tervalidasi = $request->validate([
            'jenis_pelanggaran_id' => [
                'required',
                'integer',
                Rule::exists('jenis_pelanggaran', 'id')->where('aktif', 1),
            ],
            'tanggal_kejadian' => ['required', 'date'],
            'waktu_kejadian' => ['nullable', 'date_format:H:i'],
            'lokasi_kejadian' => ['required', Rule::in(['dalam_kelas', 'luar_kelas', 'luar_sekolah'])],
            'detail_lokasi' => ['nullable', 'string', 'max:150'],
            'pengampu_id' => ['nullable', 'integer', 'exists:pengampu,id'],
            'kronologi' => ['required', 'string'],
            'hukuman_langsung_diberikan' => ['nullable', 'string'],
            'siswa' => ['required', 'array', 'min:1'],
            'siswa.*.siswa_id' => ['required', 'integer', 'distinct', 'exists:siswa,id'],
            'siswa.*.peran' => ['required', Rule::in(['pelaku', 'provokator', 'terlibat', 'korban', 'saksi'])],
            'siswa.*.catatan' => ['nullable', 'string', 'max:500'],
            'lampiran' => ['nullable', 'array', 'max:5'],
            'lampiran.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx', 'max:5120'],
            'jenis_lampiran' => ['nullable', Rule::in(['bukti_kejadian', 'berita_acara', 'surat_perjanjian', 'surat_perjanjian_bermaterai', 'lainnya'])],
            'keterangan_lampiran' => ['nullable', 'string', 'max:255'],
        ], [
            'jenis_pelanggaran_id.exists' => 'Pasal pelanggaran yang dipilih tidak valid atau sedang nonaktif.',
            'siswa.required' => 'Pilih minimal satu siswa yang terlibat dalam kejadian.',
            'siswa.*.siswa_id.distinct' => 'Siswa yang sama tidak boleh dipilih lebih dari satu kali dalam satu kasus.',
            'lampiran.*.mimes' => 'File bukti harus berupa JPG, PNG, WEBP, PDF, DOC, atau DOCX.',
            'lampiran.*.max' => 'Ukuran setiap file bukti maksimal 5 MB.',
        ]);

        $pasal = JenisPelanggaran::aktif()->findOrFail($tervalidasi['jenis_pelanggaran_id']);

        $kasus = DB::transaction(function () use ($request, $tervalidasi, $semesterAktif, $pasal): Kasus {
            $kodeKasus = $this->buatKodeKasus();

            $kasus = Kasus::query()->create([
                'kode_kasus' => $kodeKasus,
                'semester_id' => $semesterAktif->id,
                'jenis_pelanggaran_id' => $pasal->id,
                'pengampu_id' => $tervalidasi['pengampu_id'] ?? null,
                'tanggal_kejadian' => $tervalidasi['tanggal_kejadian'],
                'waktu_kejadian' => $tervalidasi['waktu_kejadian'] ?? null,
                'lokasi_kejadian' => $tervalidasi['lokasi_kejadian'],
                'detail_lokasi' => $tervalidasi['detail_lokasi'] ?? null,
                'kronologi' => $tervalidasi['kronologi'],
                'hukuman_langsung_diberikan' => $tervalidasi['hukuman_langsung_diberikan'] ?? null,
                'dilaporkan_oleh' => $request->user()->id,
                'status' => 'baru',
            ]);

            $siswaIds = collect($tervalidasi['siswa'])->pluck('siswa_id')->all();
            $petaKelasSiswa = AnggotaKelas::query()
                ->whereIn('siswa_id', $siswaIds)
                ->where('tahun_ajaran', $semesterAktif->tahun_ajaran)
                ->where('aktif', true)
                ->pluck('kelas_id', 'siswa_id');

            $peranBerpoin = ['pelaku', 'provokator', 'terlibat'];

            foreach ($tervalidasi['siswa'] as $itemSiswa) {
                $peran = $itemSiswa['peran'];
                $poinDikenakan = in_array($peran, $peranBerpoin, true) ? (int) $pasal->bobot_poin : 0;

                KasusSiswa::query()->create([
                    'kasus_id' => $kasus->id,
                    'siswa_id' => (int) $itemSiswa['siswa_id'],
                    'kelas_id' => $petaKelasSiswa[(int) $itemSiswa['siswa_id']] ?? null,
                    'peran' => $peran,
                    'poin_dikenakan' => $poinDikenakan,
                    'catatan' => $itemSiswa['catatan'] ?? null,
                ]);
            }

            if ($request->hasFile('lampiran')) {
                $jenisLampiran = $tervalidasi['jenis_lampiran'] ?? 'bukti_kejadian';
                $keteranganLampiran = $tervalidasi['keterangan_lampiran'] ?? null;

                foreach ($request->file('lampiran') as $file) {
                    $path = Storage::disk('public')->putFile('lampiran_kasus', $file);

                    LampiranKasus::query()->create([
                        'kasus_id' => $kasus->id,
                        'nama_file' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getClientMimeType(),
                        'ukuran_byte' => $file->getSize(),
                        'jenis_lampiran' => $jenisLampiran,
                        'keterangan' => $keteranganLampiran,
                        'diunggah_oleh' => $request->user()->id,
                    ]);
                }
            }

            LogAktivitas::catat(
                aksi: 'tambah',
                modul: 'kasus',
                deskripsi: "Mencatat kasus pelanggaran {$kasus->kode_kasus} ({$pasal->kode} - {$pasal->nama_jenis}) untuk " . count($tervalidasi['siswa']) . ' siswa.',
                tabelReferensi: 'kasus',
                referensiId: $kasus->id,
                dataBaru: [
                    'kode_kasus' => $kasus->kode_kasus,
                    'pasal' => $pasal->kode,
                    'bobot_poin' => $pasal->bobot_poin,
                    'jumlah_siswa' => count($tervalidasi['siswa']),
                ],
                request: $request,
            );

            return $kasus;
        });

        return redirect()
            ->route($konteks['prefixRute'] . '.kasus.show', $kasus)
            ->with('success', "Kasus pelanggaran {$kasus->kode_kasus} berhasil dicatat.");
    }

    /**
     * Detail kasus, lampiran bukti, dan riwayat tindak lanjut.
     */
    public function show(Request $request, Kasus $kasus): View
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKasus($request, $kasus, $konteks);

        $kasus->load([
            'semester',
            'jenisPelanggaran',
            'pengampu.mapel',
            'pengampu.kelas',
            'pelapor',
            'penangan',
            'kasusSiswa.siswa',
            'kasusSiswa.kelas',
            'tindakLanjut' => fn ($q) => $q->with('penangan')->orderByDesc('tanggal_tindakan')->orderByDesc('id'),
            'lampiran' => fn ($q) => $q->with('pengunggah')->orderByDesc('id'),
        ]);

        return view('kasus.show', [
            'konteks' => $konteks,
            'kasus' => $kasus,
            'bisaTindakLanjut' => in_array($konteks['activeRole'], ['wali_kelas', 'bk', 'admin'], true),
        ]);
    }

    /**
     * Tambah catatan tindak lanjut / konseling pada kasus (wali_kelas, bk, admin).
     */
    public function storeTindakLanjut(Request $request, Kasus $kasus): RedirectResponse
    {
        $konteks = $this->konteksPeran($request);
        if (! in_array($konteks['activeRole'], ['wali_kelas', 'bk', 'admin'], true)) {
            abort(403, 'Peran aktif Anda tidak berwenang mencatat tindak lanjut kasus.');
        }

        $this->pastikanBolehAksesKasus($request, $kasus, $konteks);

        $tervalidasi = $request->validate([
            'tanggal_tindakan' => ['required', 'date'],
            'jenis_tindakan' => [
                'required',
                Rule::in([
                    'teguran_lisan',
                    'peringatan_tertulis',
                    'konseling_individu',
                    'konseling_kelompok',
                    'pemanggilan_ortu',
                    'perjanjian_tertulis',
                    'skorsing',
                    'home_visit',
                    'musyawarah',
                    'lainnya',
                ]),
            ],
            'uraian_tindakan' => ['required', 'string'],
            'hasil_tindakan' => ['nullable', 'string'],
            'tindak_lanjut_berikutnya' => ['nullable', 'string', 'max:255'],
            'status_kasus' => ['nullable', Rule::in(['baru', 'diproses', 'selesai', 'dibatalkan'])],
        ]);

        DB::transaction(function () use ($request, $kasus, $tervalidasi): void {
            $tindakLanjut = TindakLanjut::query()->create([
                'kasus_id' => $kasus->id,
                'ditangani_oleh' => $request->user()->id,
                'tanggal_tindakan' => $tervalidasi['tanggal_tindakan'],
                'jenis_tindakan' => $tervalidasi['jenis_tindakan'],
                'uraian_tindakan' => $tervalidasi['uraian_tindakan'],
                'hasil_tindakan' => $tervalidasi['hasil_tindakan'] ?? null,
                'tindak_lanjut_berikutnya' => $tervalidasi['tindak_lanjut_berikutnya'] ?? null,
            ]);

            $statusLama = $kasus->status;
            $statusBaru = $tervalidasi['status_kasus'] ?: ($statusLama === 'baru' ? 'diproses' : $statusLama);

            $kasus->update([
                'ditangani_oleh' => $request->user()->id,
                'status' => $statusBaru,
            ]);

            LogAktivitas::catat(
                aksi: 'tindak_lanjut',
                modul: 'kasus',
                deskripsi: "Menambahkan tindak lanjut ({$tindakLanjut->jenis_tindakan}) pada kasus {$kasus->kode_kasus}.",
                tabelReferensi: 'tindak_lanjut',
                referensiId: $tindakLanjut->id,
                dataLama: ['status_kasus' => $statusLama],
                dataBaru: ['status_kasus' => $statusBaru, 'jenis_tindakan' => $tindakLanjut->jenis_tindakan],
                request: $request,
            );
        });

        return back()->with('success', 'Riwayat tindak lanjut berhasil ditambahkan.');
    }

    /**
     * Perbarui status penyelesaian kasus (wali_kelas, bk, admin).
     */
    public function updateStatus(Request $request, Kasus $kasus): RedirectResponse
    {
        $konteks = $this->konteksPeran($request);
        if (! in_array($konteks['activeRole'], ['wali_kelas', 'bk', 'admin'], true)) {
            abort(403, 'Peran aktif Anda tidak berwenang memperbarui status kasus.');
        }

        $this->pastikanBolehAksesKasus($request, $kasus, $konteks);

        $tervalidasi = $request->validate([
            'status' => ['required', Rule::in(['baru', 'diproses', 'selesai', 'dibatalkan'])],
        ]);

        $statusLama = $kasus->status;
        $kasus->update([
            'status' => $tervalidasi['status'],
            'ditangani_oleh' => $request->user()->id,
        ]);

        LogAktivitas::catat(
            aksi: 'ubah_status',
            modul: 'kasus',
            deskripsi: "Mengubah status kasus {$kasus->kode_kasus} dari {$statusLama} menjadi {$tervalidasi['status']}.",
            tabelReferensi: 'kasus',
            referensiId: $kasus->id,
            dataLama: ['status' => $statusLama],
            dataBaru: ['status' => $tervalidasi['status']],
            request: $request,
        );

        return back()->with('success', 'Status penyelesaian kasus berhasil diperbarui.');
    }

    /**
     * Unggah lampiran bukti tambahan ke kasus yang sudah ada.
     */
    public function storeLampiran(Request $request, Kasus $kasus): RedirectResponse
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKasus($request, $kasus, $konteks);

        $tervalidasi = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx', 'max:5120'],
            'jenis_lampiran' => ['required', Rule::in(['bukti_kejadian', 'berita_acara', 'surat_perjanjian', 'surat_perjanjian_bermaterai', 'lainnya'])],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'file.mimes' => 'File bukti harus berupa JPG, PNG, WEBP, PDF, DOC, atau DOCX.',
            'file.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        $file = $request->file('file');
        $path = Storage::disk('public')->putFile('lampiran_kasus', $file);

        $lampiran = LampiranKasus::query()->create([
            'kasus_id' => $kasus->id,
            'nama_file' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'ukuran_byte' => $file->getSize(),
            'jenis_lampiran' => $tervalidasi['jenis_lampiran'],
            'keterangan' => $tervalidasi['keterangan'] ?? null,
            'diunggah_oleh' => $request->user()->id,
        ]);

        LogAktivitas::catat(
            aksi: 'unggah_lampiran',
            modul: 'kasus',
            deskripsi: "Mengunggah lampiran '{$lampiran->nama_file}' pada kasus {$kasus->kode_kasus}.",
            tabelReferensi: 'lampiran_kasus',
            referensiId: $lampiran->id,
            dataBaru: ['nama_file' => $lampiran->nama_file, 'jenis_lampiran' => $lampiran->jenis_lampiran],
            request: $request,
        );

        return back()->with('success', 'Lampiran bukti berhasil diunggah.');
    }

    /**
     * Preview lampiran secara aman (terautentikasi & terotorisasi).
     */
    public function previewLampiran(Request $request, Kasus $kasus, LampiranKasus $lampiran): BinaryFileResponse
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKasus($request, $kasus, $konteks);
        abort_if($lampiran->kasus_id !== $kasus->id, 404);
        abort_unless(Storage::disk('public')->exists($lampiran->file_path), 404, 'Berkas lampiran tidak ditemukan.');

        return response()->file(Storage::disk('public')->path($lampiran->file_path));
    }

    /**
     * Unduh lampiran secara aman (terautentikasi & terotorisasi).
     */
    public function downloadLampiran(Request $request, Kasus $kasus, LampiranKasus $lampiran): StreamedResponse
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKasus($request, $kasus, $konteks);
        abort_if($lampiran->kasus_id !== $kasus->id, 404);
        abort_unless(Storage::disk('public')->exists($lampiran->file_path), 404, 'Berkas lampiran tidak ditemukan.');

        return Storage::disk('public')->download($lampiran->file_path, $lampiran->nama_file);
    }

    /**
     * Hapus lampiran kasus.
     */
    public function destroyLampiran(Request $request, Kasus $kasus, LampiranKasus $lampiran): RedirectResponse
    {
        $konteks = $this->konteksPeran($request);
        $this->pastikanBolehAksesKasus($request, $kasus, $konteks);
        abort_if($lampiran->kasus_id !== $kasus->id, 404);

        $bolehHapus = in_array($konteks['activeRole'], ['bk', 'admin', 'wali_kelas'], true)
            || $lampiran->diunggah_oleh === $request->user()->id;
        abort_unless($bolehHapus, 403, 'Anda tidak berwenang menghapus lampiran ini.');

        $namaFile = $lampiran->nama_file;
        $lampiranId = $lampiran->id;

        if (Storage::disk('public')->exists($lampiran->file_path)) {
            Storage::disk('public')->delete($lampiran->file_path);
        }

        $lampiran->delete();

        LogAktivitas::catat(
            aksi: 'hapus_lampiran',
            modul: 'kasus',
            deskripsi: "Menghapus lampiran '{$namaFile}' dari kasus {$kasus->kode_kasus}.",
            tabelReferensi: 'lampiran_kasus',
            referensiId: $lampiranId,
            request: $request,
        );

        return back()->with('success', 'Lampiran berhasil dihapus.');
    }

    /**
     * Konteks peran aktif pengguna untuk routing dan tampilan dinamis.
     *
     * @return array{activeRole: string, prefixRute: string, labelPeran: string}
     */
    private function konteksPeran(Request $request): array
    {
        $activeRole = $request->user()->activeRole();

        $prefixRute = match ($activeRole) {
            'admin' => 'admin',
            'guru_mapel' => 'guru-mapel',
            'wali_kelas' => 'wali-kelas',
            default => 'bk',
        };

        return [
            'activeRole' => $activeRole,
            'prefixRute' => $prefixRute,
            'labelPeran' => User::labelForRole($activeRole),
        ];
    }

    /**
     * Terapkan filter pembatasan akses data kasus berdasarkan peran aktif.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<Kasus>  $query
     * @param  array{activeRole: string, prefixRute: string, labelPeran: string}  $konteks
     */
    private function terapkanPembatasanPeran($query, Request $request, array $konteks): void
    {
        $user = $request->user();

        if ($konteks['activeRole'] === 'wali_kelas') {
            $kelasIds = Kelas::query()
                ->where('wali_kelas_id', $user->guru_id)
                ->pluck('id')
                ->all();

            $query->where(function ($sub) use ($user, $kelasIds): void {
                $sub->where('dilaporkan_oleh', $user->id);
                if (! empty($kelasIds)) {
                    $sub->orWhereHas('kasusSiswa', fn ($ks) => $ks->whereIn('kelas_id', $kelasIds));
                }
            });
        } elseif ($konteks['activeRole'] === 'guru_mapel') {
            $query->where(function ($sub) use ($user): void {
                $sub->where('dilaporkan_oleh', $user->id);
                if ($user->guru_id) {
                    $sub->orWhereHas('pengampu', fn ($pg) => $pg->where('guru_id', $user->guru_id));
                }
            });
        }
    }

    /**
     * Pastikan pengguna berhak mengakses detail kasus tertentu.
     *
     * @param  array{activeRole: string, prefixRute: string, labelPeran: string}  $konteks
     */
    private function pastikanBolehAksesKasus(Request $request, Kasus $kasus, array $konteks): void
    {
        if (in_array($konteks['activeRole'], ['admin', 'bk'], true)) {
            return;
        }

        $user = $request->user();
        if ((int) $kasus->dilaporkan_oleh === (int) $user->id) {
            return;
        }

        if ($konteks['activeRole'] === 'wali_kelas' && $user->guru_id) {
            $kelasIds = Kelas::query()
                ->where('wali_kelas_id', $user->guru_id)
                ->pluck('id')
                ->all();

            $adaDiKelasBinaan = $kasus->kasusSiswa()->whereIn('kelas_id', $kelasIds)->exists();
            if ($adaDiKelasBinaan) {
                return;
            }
        }

        if ($konteks['activeRole'] === 'guru_mapel' && $user->guru_id && $kasus->pengampu_id) {
            if ((int) $kasus->pengampu?->guru_id === (int) $user->guru_id) {
                return;
            }
        }

        abort(403, 'Anda tidak berwenang mengakses kasus ini.');
    }

    private function buatKodeKasus(): string
    {
        $tanggal = now()->format('Ymd');
        do {
            $kode = 'KSS-' . $tanggal . '-' . strtoupper(Str::random(4));
        } while (Kasus::query()->where('kode_kasus', $kode)->exists());

        return $kode;
    }
}
