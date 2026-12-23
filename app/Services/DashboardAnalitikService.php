<?php

namespace App\Services;

use App\Models\AturanSanksiPoin;
use App\Models\AturanSp;
use App\Models\Kasus;
use App\Models\Kelas;
use App\Models\Pengampu;
use App\Models\PengaturanSekolah;
use App\Models\Semester;
use App\Models\SuratPanggilan;
use App\Models\SuratPeringatan;
use App\Support\SqlView;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardAnalitikService
{
    /**
     * Ambil parameter ambang batas kedisiplinan dari pengaturan sekolah.
     *
     * @return array{batas_hadir_min: int, poin_maksimal: int, ambang_mendekati_poin: int}
     */
    public function ambilParameterBatas(): array
    {
        $pengaturan = PengaturanSekolah::query()->first();
        $batasHadirMin = (int) ($pengaturan?->batas_hadir_min_persen ?? 75);
        $poinMaksimal = (int) ($pengaturan?->poin_maksimal_tahunan ?? 125);

        return [
            'batas_hadir_min' => $batasHadirMin > 0 ? $batasHadirMin : 75,
            'poin_maksimal' => $poinMaksimal > 0 ? $poinMaksimal : 125,
            'ambang_mendekati_poin' => 60,
        ];
    }

    /**
     * Daftar peringatan dini siswa dengan persentase kehadiran per mapel di bawah batas minimum (< 75%)
     * yang belum tercakup oleh Surat Peringatan jalur alfa pada semester berjalan.
     *
     * @param  array<int, int>|null  $kelasIds
     * @param  array<int, int>|null  $pengampuIds
     * @return array{daftar: Collection<int, object>, total_baris: int, total_siswa_unik: int}
     */
    public function peringatanDiniKehadiran(
        ?int $semesterId,
        int $batasHadirMin = 75,
        ?array $kelasIds = null,
        ?array $pengampuIds = null,
        int $limit = 8,
    ): array {
        if ($semesterId === null || $semesterId <= 0) {
            return [
                'daftar' => collect(),
                'total_baris' => 0,
                'total_siswa_unik' => 0,
            ];
        }

        $dibatasiCakupan = $kelasIds !== null || $pengampuIds !== null;
        $punyaKelas = ! empty($kelasIds);
        $punyaPengampu = ! empty($pengampuIds);

        if ($dibatasiCakupan && ! $punyaKelas && ! $punyaPengampu) {
            return [
                'daftar' => collect(),
                'total_baris' => 0,
                'total_siswa_unik' => 0,
            ];
        }

        $semuaKandidat = SqlView::table('v_rekap_mapel_semester')
            ->where('semester_id', $semesterId)
            ->where('total_pertemuan', '>', 0)
            ->where('persentase_hadir', '<', $batasHadirMin)
            ->when($dibatasiCakupan, function ($q) use ($punyaKelas, $kelasIds, $punyaPengampu, $pengampuIds): void {
                $q->where(function ($sub) use ($punyaKelas, $kelasIds, $punyaPengampu, $pengampuIds): void {
                    if ($punyaKelas && $punyaPengampu) {
                        $sub->whereIn('kelas_id', $kelasIds)
                            ->orWhereIn('pengampu_id', $pengampuIds);
                    } elseif ($punyaKelas) {
                        $sub->whereIn('kelas_id', $kelasIds);
                    } else {
                        $sub->whereIn('pengampu_id', $pengampuIds);
                    }
                });
            })
            ->orderBy('persentase_hadir')
            ->orderByDesc('total_alfa')
            ->orderBy('nama_kelas')
            ->orderBy('nama_siswa')
            ->get();

        if ($semuaKandidat->isEmpty()) {
            return [
                'daftar' => collect(),
                'total_baris' => 0,
                'total_siswa_unik' => 0,
            ];
        }

        $siswaIds = $semuaKandidat->pluck('siswa_id')->unique()->values()->all();

        $aturanSpAktif = AturanSp::query()
            ->aktif()
            ->orderByDesc('tingkat_sp')
            ->get(['tingkat_sp', 'batas_alfa']);

        $spAlfaTerbit = SuratPeringatan::query()
            ->where('semester_id', $semesterId)
            ->where('jalur', 'alfa')
            ->where('status', '<>', 'dibatalkan')
            ->whereIn('siswa_id', $siswaIds)
            ->get(['siswa_id', 'mapel_id', 'tingkat_sp'])
            ->groupBy(fn (SuratPeringatan $sp): string => $sp->siswa_id.'-'.$sp->mapel_id)
            ->map(fn (Collection $items): int => (int) ($items->max('tingkat_sp') ?? 0));

        $belumDitindaklanjuti = $semuaKandidat
            ->filter(function (object $baris) use ($aturanSpAktif, $spAlfaTerbit): bool {
                $kunci = $baris->siswa_id.'-'.$baris->mapel_id;

                if (! $spAlfaTerbit->has($kunci)) {
                    return true;
                }

                $totalAlfa = (int) ($baris->total_alfa ?? 0);
                $tingkatSpDibutuhkan = (int) ($aturanSpAktif
                    ->filter(fn (AturanSp $aturan): bool => $totalAlfa >= (int) $aturan->batas_alfa)
                    ->max('tingkat_sp') ?? 0);

                return $spAlfaTerbit->get($kunci) < $tingkatSpDibutuhkan;
            })
            ->values();

        return [
            'daftar' => $belumDitindaklanjuti->take($limit)->values(),
            'total_baris' => $belumDitindaklanjuti->count(),
            'total_siswa_unik' => $belumDitindaklanjuti->pluck('siswa_id')->unique()->count(),
        ];
    }

    /**
     * Daftar peringatan dini siswa dengan akumulasi poin tahunan tinggi / mendekati batas maksimal 125 poin
     * yang belum tercakup oleh Surat Peringatan jalur poin pada tahun ajaran berjalan.
     *
     * @param  array<int, int>|null  $kelasIds
     * @return array{
     *     daftar: Collection<int, object>,
     *     total_mendekati: int,
     *     total_waspada: int,
     *     distribusi_kategori: array{aman: int, perhatian: int, sp1: int, kritis: int}
     * }
     */
    public function peringatanDiniPoin(
        ?string $tahunAjaran,
        ?array $kelasIds = null,
        int $ambangPeringatan = 30,
        int $limit = 8,
    ): array {
        $kosong = [
            'daftar' => collect(),
            'total_mendekati' => 0,
            'total_waspada' => 0,
            'distribusi_kategori' => [
                'aman' => 0,
                'perhatian' => 0,
                'sp1' => 0,
                'kritis' => 0,
            ],
        ];

        if ($tahunAjaran === null || $tahunAjaran === '' || ($kelasIds !== null && empty($kelasIds))) {
            return $kosong;
        }

        $baseQuery = SqlView::table('v_poin_pelanggaran_tahunan')
            ->where('tahun_ajaran', $tahunAjaran)
            ->when($kelasIds !== null, fn ($q) => $q->whereIn('kelas_id', $kelasIds));

        $rekapKategori = (clone $baseQuery)
            ->select('kategori_status', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('kategori_status')
            ->pluck('jumlah', 'kategori_status');

        $distribusi = [
            'aman' => (int) ($rekapKategori['aman'] ?? 0),
            'perhatian' => (int) ($rekapKategori['perhatian'] ?? 0),
            'sp1' => (int) ($rekapKategori['sp1'] ?? 0),
            'kritis' => (int) ($rekapKategori['kritis'] ?? 0),
        ];

        $semuaWaspada = (clone $baseQuery)
            ->where('total_poin', '>=', $ambangPeringatan)
            ->orderByDesc('total_poin')
            ->orderBy('nama_kelas')
            ->orderBy('nama_siswa')
            ->get();

        if ($semuaWaspada->isEmpty()) {
            return [
                'daftar' => collect(),
                'total_mendekati' => 0,
                'total_waspada' => 0,
                'distribusi_kategori' => $distribusi,
            ];
        }

        $siswaIds = $semuaWaspada->pluck('siswa_id')->unique()->values()->all();

        $aturanPoinAktif = AturanSanksiPoin::query()
            ->aktif()
            ->orderByDesc('batas_poin')
            ->get(['id', 'jenjang', 'batas_poin', 'tingkat_sp']);

        $spPoinTerbit = SuratPeringatan::query()
            ->with('aturanSanksiPoin:id,jenjang,batas_poin,tingkat_sp')
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('jalur', 'poin')
            ->where('status', '<>', 'dibatalkan')
            ->whereIn('siswa_id', $siswaIds)
            ->get(['id', 'siswa_id', 'aturan_sanksi_poin_id', 'tingkat_sp'])
            ->groupBy('siswa_id');

        $belumDitindaklanjuti = $semuaWaspada
            ->filter(function (object $baris) use ($aturanPoinAktif, $spPoinTerbit): bool {
                $daftarSpSiswa = $spPoinTerbit->get($baris->siswa_id);

                if ($daftarSpSiswa === null || $daftarSpSiswa->isEmpty()) {
                    return true;
                }

                $totalPoin = (int) ($baris->total_poin ?? 0);
                $aturanDibutuhkan = $aturanPoinAktif->first(
                    fn (AturanSanksiPoin $aturan): bool => $totalPoin >= (int) $aturan->batas_poin
                );

                if ($aturanDibutuhkan === null) {
                    return false;
                }

                $sudahTercakup = $daftarSpSiswa->contains(function (SuratPeringatan $sp) use ($aturanDibutuhkan): bool {
                    $jenjangTerbit = (int) ($sp->aturanSanksiPoin?->jenjang ?? 0);
                    $batasTerbit = (int) ($sp->aturanSanksiPoin?->batas_poin ?? 0);
                    $tingkatTerbit = (int) ($sp->tingkat_sp ?? 0);

                    return $jenjangTerbit >= (int) $aturanDibutuhkan->jenjang
                        || $batasTerbit >= (int) $aturanDibutuhkan->batas_poin
                        || ($aturanDibutuhkan->tingkat_sp !== null && $tingkatTerbit >= (int) $aturanDibutuhkan->tingkat_sp);
                });

                return ! $sudahTercakup;
            })
            ->values();

        return [
            'daftar' => $belumDitindaklanjuti->take($limit)->values(),
            'total_mendekati' => $belumDitindaklanjuti
                ->filter(fn (object $baris): bool => (int) ($baris->total_poin ?? 0) >= 75)
                ->count(),
            'total_waspada' => $belumDitindaklanjuti->count(),
            'distribusi_kategori' => $distribusi,
        ];
    }

    /**
     * Ringkasan statistik kasus pelanggaran, Surat Peringatan (SP), dan Surat Panggilan Orang Tua sesuai cakupan peran.
     *
     * @param  array<int, int>|null  $kelasIds
     * @param  array<int, int>|null  $pengampuIds
     * @param  array<int, int>|null  $kelasBinaanIds
     * @return array{
     *     kasus: array{total: int, baru: int, diproses: int, selesai: int, ringan: int, sedang: int, berat: int, do: int},
     *     sp: array{total: int, sp1: int, sp2: int, sp3: int, jalur_alfa: int, jalur_poin: int, diterbitkan: int, diserahkan: int, ditandatangani: int, antrean_alfa: int, antrean_poin: int},
     *     panggilan: array{total: int, diterbitkan: int, hadir: int, tidak_hadir: int, dijadwalkan_ulang: int}
     * }
     */
    public function ringkasanKasusDanSp(
        ?int $semesterId,
        ?string $tahunAjaran,
        ?array $kelasIds = null,
        ?int $pelaporUserId = null,
        ?array $pengampuIds = null,
        ?array $kelasBinaanIds = null,
    ): array {
        $dibatasiCakupan = $kelasIds !== null || $pelaporUserId !== null || $pengampuIds !== null || $kelasBinaanIds !== null;
        $punyaAksesKasus = ! $dibatasiCakupan
            || $pelaporUserId !== null
            || ! empty($pengampuIds)
            || ! empty($kelasBinaanIds)
            || ! empty($kelasIds);

        if (! $punyaAksesKasus) {
            return [
                'kasus' => ['total' => 0, 'baru' => 0, 'diproses' => 0, 'selesai' => 0, 'ringan' => 0, 'sedang' => 0, 'berat' => 0, 'do' => 0],
                'sp' => ['total' => 0, 'sp1' => 0, 'sp2' => 0, 'sp3' => 0, 'jalur_alfa' => 0, 'jalur_poin' => 0, 'diterbitkan' => 0, 'diserahkan' => 0, 'ditandatangani' => 0, 'antrean_alfa' => 0, 'antrean_poin' => 0],
                'panggilan' => ['total' => 0, 'diterbitkan' => 0, 'hadir' => 0, 'tidak_hadir' => 0, 'dijadwalkan_ulang' => 0],
            ];
        }

        $filterKelasKasus = $kelasBinaanIds ?? ($pelaporUserId === null && $pengampuIds === null ? $kelasIds : null);

        // 1. Statistik Kasus
        $kasusQuery = Kasus::query()
            ->join('jenis_pelanggaran', 'jenis_pelanggaran.id', '=', 'kasus.jenis_pelanggaran_id')
            ->where('kasus.status', '<>', 'dibatalkan')
            ->when($semesterId !== null && $semesterId > 0, fn ($q) => $q->where('kasus.semester_id', $semesterId))
            ->when($dibatasiCakupan, function ($q) use ($pelaporUserId, $pengampuIds, $filterKelasKasus): void {
                $q->where(function ($sub) use ($pelaporUserId, $pengampuIds, $filterKelasKasus): void {
                    $adaKondisi = false;

                    if ($pelaporUserId !== null) {
                        $sub->where('kasus.dilaporkan_oleh', $pelaporUserId);
                        $adaKondisi = true;
                    }

                    if (! empty($pengampuIds)) {
                        $method = $adaKondisi ? 'orWhereIn' : 'whereIn';
                        $sub->{$method}('kasus.pengampu_id', $pengampuIds);
                        $adaKondisi = true;
                    }

                    if (! empty($filterKelasKasus)) {
                        $closure = function ($ks) use ($filterKelasKasus): void {
                            $ks->select(DB::raw(1))
                                ->from('kasus_siswa')
                                ->whereColumn('kasus_siswa.kasus_id', 'kasus.id')
                                ->whereIn('kasus_siswa.kelas_id', $filterKelasKasus);
                        };
                        if ($adaKondisi) {
                            $sub->orWhereExists($closure);
                        } else {
                            $sub->whereExists($closure);
                        }
                        $adaKondisi = true;
                    }

                    if (! $adaKondisi) {
                        $sub->whereRaw('1 = 0');
                    }
                });
            });

        $agregatKasus = (clone $kasusQuery)->selectRaw("
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN kasus.status = 'baru' THEN 1 ELSE 0 END), 0) as baru,
            COALESCE(SUM(CASE WHEN kasus.status = 'diproses' THEN 1 ELSE 0 END), 0) as diproses,
            COALESCE(SUM(CASE WHEN kasus.status = 'selesai' THEN 1 ELSE 0 END), 0) as selesai,
            COALESCE(SUM(CASE WHEN jenis_pelanggaran.kriteria = 'ringan' THEN 1 ELSE 0 END), 0) as ringan,
            COALESCE(SUM(CASE WHEN jenis_pelanggaran.kriteria = 'sedang' THEN 1 ELSE 0 END), 0) as sedang,
            COALESCE(SUM(CASE WHEN jenis_pelanggaran.kriteria = 'berat' THEN 1 ELSE 0 END), 0) as berat,
            COALESCE(SUM(CASE WHEN jenis_pelanggaran.kriteria = 'do' THEN 1 ELSE 0 END), 0) as kriteria_do
        ")->first();

        $kelasKosongTerbatas = $kelasIds !== null && empty($kelasIds);

        // 2. Statistik Surat Peringatan
        $agregatSp = null;
        if (! $kelasKosongTerbatas) {
            $spQuery = SuratPeringatan::query()
                ->where('status', '<>', 'dibatalkan')
                ->when($tahunAjaran !== null && $tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
                ->when($kelasIds !== null, fn ($q) => $q->whereIn('kelas_id', $kelasIds));

            $agregatSp = (clone $spQuery)->selectRaw("
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN tingkat_sp = 1 THEN 1 ELSE 0 END), 0) as sp1,
                COALESCE(SUM(CASE WHEN tingkat_sp = 2 THEN 1 ELSE 0 END), 0) as sp2,
                COALESCE(SUM(CASE WHEN tingkat_sp = 3 THEN 1 ELSE 0 END), 0) as sp3,
                COALESCE(SUM(CASE WHEN jalur = 'alfa' THEN 1 ELSE 0 END), 0) as jalur_alfa,
                COALESCE(SUM(CASE WHEN jalur = 'poin' THEN 1 ELSE 0 END), 0) as jalur_poin,
                COALESCE(SUM(CASE WHEN status = 'diterbitkan' THEN 1 ELSE 0 END), 0) as diterbitkan,
                COALESCE(SUM(CASE WHEN status IN ('diserahkan', 'disampaikan') THEN 1 ELSE 0 END), 0) as diserahkan,
                COALESCE(SUM(CASE WHEN status = 'ditandatangani' THEN 1 ELSE 0 END), 0) as ditandatangani
            ")->first();
        }

        $dibatasiAlfa = $kelasBinaanIds !== null || $pengampuIds !== null;
        $antreanAlfa = 0;

        if ($semesterId !== null && $semesterId > 0) {
            if ($dibatasiAlfa) {
                $punyaBinaan = ! empty($kelasBinaanIds);
                $punyaAmpu = ! empty($pengampuIds);
                if ($punyaBinaan || $punyaAmpu) {
                    $antreanAlfa = SqlView::table('v_perlu_sp')
                        ->where('semester_id', $semesterId)
                        ->where(function ($sub) use ($punyaBinaan, $kelasBinaanIds, $punyaAmpu, $pengampuIds): void {
                            if ($punyaBinaan && $punyaAmpu) {
                                $sub->whereIn('kelas_id', $kelasBinaanIds)
                                    ->orWhereIn('pengampu_id', $pengampuIds);
                            } elseif ($punyaBinaan) {
                                $sub->whereIn('kelas_id', $kelasBinaanIds);
                            } else {
                                $sub->whereIn('pengampu_id', $pengampuIds);
                            }
                        })
                        ->count();
                }
            } elseif (! $kelasKosongTerbatas) {
                $antreanAlfa = SqlView::table('v_perlu_sp')
                    ->where('semester_id', $semesterId)
                    ->when($kelasIds !== null, fn ($q) => $q->whereIn('kelas_id', $kelasIds))
                    ->count();
            }
        }

        $antreanPoin = ($tahunAjaran !== null && $tahunAjaran !== '' && ! $kelasKosongTerbatas)
            ? SqlView::table('v_perlu_sanksi_poin')
                ->where('tahun_ajaran', $tahunAjaran)
                ->when($kelasIds !== null, fn ($q) => $q->whereIn('kelas_id', $kelasIds))
                ->count()
            : 0;

        // 3. Statistik Surat Panggilan Orang Tua
        $agregatPanggilan = null;
        if (! $kelasKosongTerbatas) {
            $panggilanQuery = SuratPanggilan::query()
                ->where('status', '<>', 'dibatalkan')
                ->when($semesterId !== null && $semesterId > 0, fn ($q) => $q->where('semester_id', $semesterId))
                ->when($kelasIds !== null, fn ($q) => $q->whereIn('kelas_id', $kelasIds));

            $agregatPanggilan = (clone $panggilanQuery)->selectRaw("
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN status = 'diterbitkan' THEN 1 ELSE 0 END), 0) as diterbitkan,
                COALESCE(SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END), 0) as hadir,
                COALESCE(SUM(CASE WHEN status = 'tidak_hadir' THEN 1 ELSE 0 END), 0) as tidak_hadir,
                COALESCE(SUM(CASE WHEN status = 'dijadwalkan_ulang' THEN 1 ELSE 0 END), 0) as dijadwalkan_ulang
            ")->first();
        }

        return [
            'kasus' => [
                'total' => (int) ($agregatKasus->total ?? 0),
                'baru' => (int) ($agregatKasus->baru ?? 0),
                'diproses' => (int) ($agregatKasus->diproses ?? 0),
                'selesai' => (int) ($agregatKasus->selesai ?? 0),
                'ringan' => (int) ($agregatKasus->ringan ?? 0),
                'sedang' => (int) ($agregatKasus->sedang ?? 0),
                'berat' => (int) ($agregatKasus->berat ?? 0),
                'do' => (int) ($agregatKasus->kriteria_do ?? 0),
            ],
            'sp' => [
                'total' => (int) ($agregatSp->total ?? 0),
                'sp1' => (int) ($agregatSp->sp1 ?? 0),
                'sp2' => (int) ($agregatSp->sp2 ?? 0),
                'sp3' => (int) ($agregatSp->sp3 ?? 0),
                'jalur_alfa' => (int) ($agregatSp->jalur_alfa ?? 0),
                'jalur_poin' => (int) ($agregatSp->jalur_poin ?? 0),
                'diterbitkan' => (int) ($agregatSp->diterbitkan ?? 0),
                'diserahkan' => (int) ($agregatSp->diserahkan ?? 0),
                'ditandatangani' => (int) ($agregatSp->ditandatangani ?? 0),
                'antrean_alfa' => $antreanAlfa,
                'antrean_poin' => $antreanPoin,
            ],
            'panggilan' => [
                'total' => (int) ($agregatPanggilan->total ?? 0),
                'diterbitkan' => (int) ($agregatPanggilan->diterbitkan ?? 0),
                'hadir' => (int) ($agregatPanggilan->hadir ?? 0),
                'tidak_hadir' => (int) ($agregatPanggilan->tidak_hadir ?? 0),
                'dijadwalkan_ulang' => (int) ($agregatPanggilan->dijadwalkan_ulang ?? 0),
            ],
        ];
    }

    /**
     * Analitik monitoring eksekutif lintas kelas dan semester khusus Kepala Sekolah.
     *
     * @return array{
     *     rata_kehadiran_sekolah: float,
     *     kepatuhan_guru: array{total_pengampu: int, pengampu_aktif_input: int, persentase: float, total_pertemuan: int},
     *     rekap_lintas_kelas: Collection<int, array<string, mixed>>,
     *     tren_pasal: Collection<int, object>,
     *     tren_bulanan: array<int, array{bulan: int, label: string, alfa: int, sakit_izin: int, kasus: int}>,
     *     sp_terbaru: Collection<int, SuratPeringatan>,
     *     panggilan_terbaru: Collection<int, SuratPanggilan>
     * }
     */
    public function analitikEksekutifKepsek(?Semester $semesterTerpilih, int $batasHadirMin = 75): array
    {
        $semesterId = $semesterTerpilih?->id;
        $tahunAjaran = $semesterTerpilih?->tahun_ajaran ?? '';

        // 1. Rata-rata kehadiran sekolah per mapel pada semester terpilih
        $rataKehadiran = 100.0;
        if ($semesterId !== null) {
            $avgHadir = SqlView::table('v_rekap_mapel_semester')
                ->where('semester_id', $semesterId)
                ->where('total_pertemuan', '>', 0)
                ->avg('persentase_hadir');

            if ($avgHadir !== null) {
                $rataKehadiran = round((float) $avgHadir, 1);
            }
        }

        // 2. Kepatuhan input absensi guru mapel pada semester terpilih
        $totalPengampu = 0;
        $pengampuAktifInput = 0;
        $totalPertemuan = 0;

        if ($semesterId !== null) {
            $daftarPengampu = Pengampu::query()
                ->withCount('pertemuan')
                ->where('semester_id', $semesterId)
                ->where('aktif', true)
                ->get();

            $totalPengampu = $daftarPengampu->count();
            $pengampuAktifInput = $daftarPengampu->where('pertemuan_count', '>', 0)->count();
            $totalPertemuan = (int) $daftarPengampu->sum('pertemuan_count');
        }

        $persenKepatuhan = $totalPengampu > 0
            ? round(($pengampuAktifInput / $totalPengampu) * 100, 1)
            : 0.0;

        // 3. Rekap kedisiplinan lintas kelas
        $daftarKelas = Kelas::query()
            ->with('waliKelas')
            ->withCount(['anggotaKelas as siswa_aktif_count' => fn ($q) => $q->where('aktif', true)])
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->where('aktif', true)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();

        $absensiPerKelas = $semesterId !== null
            ? SqlView::table('v_rekap_mapel_semester')
                ->selectRaw('
                    kelas_id,
                    ROUND(AVG(CASE WHEN total_pertemuan > 0 THEN persentase_hadir ELSE NULL END), 1) as rata_hadir,
                    COALESCE(SUM(total_alfa), 0) as total_alfa,
                    COUNT(DISTINCT CASE WHEN total_pertemuan > 0 AND persentase_hadir < ? THEN siswa_id ELSE NULL END) as siswa_hadir_rendah
                ', [$batasHadirMin])
                ->where('semester_id', $semesterId)
                ->groupBy('kelas_id')
                ->get()
                ->keyBy('kelas_id')
            : collect();

        $kasusPerKelas = $semesterId !== null
            ? DB::table('kasus_siswa')
                ->join('kasus', 'kasus.id', '=', 'kasus_siswa.kasus_id')
                ->selectRaw('kasus_siswa.kelas_id, COUNT(DISTINCT kasus.id) as jumlah_kasus')
                ->where('kasus.semester_id', $semesterId)
                ->where('kasus.status', '<>', 'dibatalkan')
                ->whereNotNull('kasus_siswa.kelas_id')
                ->groupBy('kasus_siswa.kelas_id')
                ->pluck('jumlah_kasus', 'kelas_id')
            : collect();

        $poinTinggiPerKelas = $tahunAjaran !== ''
            ? SqlView::table('v_poin_pelanggaran_tahunan')
                ->selectRaw('kelas_id, COUNT(*) as siswa_poin_tinggi')
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('total_poin', '>=', 75)
                ->groupBy('kelas_id')
                ->pluck('siswa_poin_tinggi', 'kelas_id')
            : collect();

        $spPerKelas = $tahunAjaran !== ''
            ? SuratPeringatan::query()
                ->selectRaw('kelas_id, COUNT(*) as jumlah_sp')
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('status', '<>', 'dibatalkan')
                ->whereNotNull('kelas_id')
                ->groupBy('kelas_id')
                ->pluck('jumlah_sp', 'kelas_id')
            : collect();

        $rekapLintasKelas = $daftarKelas->map(function (Kelas $kelas) use ($absensiPerKelas, $kasusPerKelas, $poinTinggiPerKelas, $spPerKelas): array {
            $statAbsen = $absensiPerKelas->get($kelas->id);

            return [
                'kelas_id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'tingkat' => $kelas->tingkat,
                'wali_kelas' => $kelas->waliKelas?->nama_lengkap ?? '-',
                'jumlah_siswa' => (int) $kelas->siswa_aktif_count,
                'rata_hadir' => $statAbsen?->rata_hadir !== null ? (float) $statAbsen->rata_hadir : 100.0,
                'total_alfa' => (int) ($statAbsen->total_alfa ?? 0),
                'siswa_hadir_rendah' => (int) ($statAbsen->siswa_hadir_rendah ?? 0),
                'jumlah_kasus' => (int) ($kasusPerKelas[$kelas->id] ?? 0),
                'siswa_poin_tinggi' => (int) ($poinTinggiPerKelas[$kelas->id] ?? 0),
                'jumlah_sp' => (int) ($spPerKelas[$kelas->id] ?? 0),
            ];
        });

        // 4. Tren pelanggaran per pasal terbanyak
        $trenPasal = DB::table('kasus')
            ->join('jenis_pelanggaran', 'jenis_pelanggaran.id', '=', 'kasus.jenis_pelanggaran_id')
            ->leftJoin('kasus_siswa', function ($join): void {
                $join->on('kasus_siswa.kasus_id', '=', 'kasus.id')
                    ->whereIn('kasus_siswa.peran', ['pelaku', 'provokator', 'terlibat']);
            })
            ->where('kasus.status', '<>', 'dibatalkan')
            ->when($semesterId !== null, fn ($q) => $q->where('kasus.semester_id', $semesterId))
            ->selectRaw('
                jenis_pelanggaran.kode,
                jenis_pelanggaran.nama_jenis,
                jenis_pelanggaran.kriteria,
                jenis_pelanggaran.bobot_poin,
                COUNT(DISTINCT kasus.id) as jumlah_kasus,
                COUNT(kasus_siswa.id) as jumlah_pelaku,
                COALESCE(SUM(kasus_siswa.poin_dikenakan), 0) as total_poin_tercatat
            ')
            ->groupBy(
                'jenis_pelanggaran.id',
                'jenis_pelanggaran.kode',
                'jenis_pelanggaran.nama_jenis',
                'jenis_pelanggaran.kriteria',
                'jenis_pelanggaran.bobot_poin'
            )
            ->orderByDesc('jumlah_kasus')
            ->orderByDesc('total_poin_tercatat')
            ->limit(6)
            ->get();

        // 5. Tren bulanan (6 bulan sesuai semester ganjil/genap)
        $daftarBulan = ($semesterTerpilih?->semester === 'genap')
            ? [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun']
            : [7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

        $absensiBulanan = $semesterId !== null
            ? SqlView::table('v_rekap_bulanan_mapel')
                ->where('semester_id', $semesterId)
                ->whereNotNull('bulan')
                ->selectRaw('bulan, COALESCE(SUM(total_alfa), 0) as alfa, COALESCE(SUM(total_sakit + total_izin), 0) as sakit_izin')
                ->groupBy('bulan')
                ->get()
                ->keyBy('bulan')
            : collect();

        $ekspresiBulan = DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', tanggal_kejadian) AS INTEGER)"
            : 'MONTH(tanggal_kejadian)';

        $kasusBulanan = $semesterId !== null
            ? Kasus::query()
                ->where('semester_id', $semesterId)
                ->where('status', '<>', 'dibatalkan')
                ->selectRaw("{$ekspresiBulan} as bulan, COUNT(*) as jumlah")
                ->groupBy(DB::raw($ekspresiBulan))
                ->pluck('jumlah', 'bulan')
            : collect();

        $trenBulanan = [];
        foreach ($daftarBulan as $nomorBulan => $namaSingkat) {
            $statBulan = $absensiBulanan->get($nomorBulan);
            $trenBulanan[] = [
                'bulan' => $nomorBulan,
                'label' => $namaSingkat,
                'alfa' => (int) ($statBulan->alfa ?? 0),
                'sakit_izin' => (int) ($statBulan->sakit_izin ?? 0),
                'kasus' => (int) ($kasusBulanan[$nomorBulan] ?? 0),
            ];
        }

        // 6. Dokumen SP & Surat Panggilan terbaru untuk pemantauan eksekutif
        $spTerbaru = SuratPeringatan::query()
            ->with(['siswa', 'kelas', 'mapel', 'aturanSanksiPoin'])
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $panggilanTerbaru = SuratPanggilan::query()
            ->with(['siswa', 'kelas'])
            ->when($semesterId !== null, fn ($q) => $q->where('semester_id', $semesterId))
            ->orderByDesc('tanggal_surat')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return [
            'rata_kehadiran_sekolah' => $rataKehadiran,
            'kepatuhan_guru' => [
                'total_pengampu' => $totalPengampu,
                'pengampu_aktif_input' => $pengampuAktifInput,
                'persentase' => $persenKepatuhan,
                'total_pertemuan' => $totalPertemuan,
            ],
            'rekap_lintas_kelas' => $rekapLintasKelas,
            'tren_pasal' => $trenPasal,
            'tren_bulanan' => $trenBulanan,
            'sp_terbaru' => $spTerbaru,
            'panggilan_terbaru' => $panggilanTerbaru,
        ];
    }
}