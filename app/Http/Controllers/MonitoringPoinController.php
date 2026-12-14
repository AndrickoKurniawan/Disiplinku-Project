<?php

namespace App\Http\Controllers;

use App\Models\AturanSanksiPoin;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonitoringPoinController extends Controller
{
    /**
     * Halaman Monitoring Poin Pelanggaran Tahunan (v_poin_pelanggaran_tahunan)
     * & Daftar Siswa Wajib Sanksi Bertahap (v_perlu_sanksi_poin).
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $isWaliKelas = ! $user->hasAnyRole(['admin', 'bk']) && $user->hasRole('wali_kelas');
        $prefixRute = match (true) {
            $request->routeIs('admin.*') && $user->hasRole('admin') => 'admin',
            $request->routeIs('bk.*') && $user->hasRole('bk') => 'bk',
            $request->routeIs('wali-kelas.*') && $user->hasRole('wali_kelas') => 'wali-kelas',
            $user->hasRole('admin') => 'admin',
            $user->hasRole('bk') => 'bk',
            default => 'wali-kelas',
        };
        $labelPeran = $user->rolesSummaryLabel(' • ');

        $daftarTahunAjaran = Semester::query()
            ->select('tahun_ajaran')
            ->distinct()
            ->orderByDesc('tahun_ajaran')
            ->pluck('tahun_ajaran');

        $semesterAktif = Semester::query()->where('aktif', true)->first()
            ?? Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

        $tahunAjaran = $request->string('tahun_ajaran')->trim()->value() ?: ($semesterAktif?->tahun_ajaran ?? '');

        $daftarKelas = $this->daftarKelasSesuaiPeran($isWaliKelas, $request->user()->guru_id, $tahunAjaran);
        $kelasIds = $daftarKelas->pluck('id')->all();

        $kelasId = $request->integer('kelas_id');
        if ($isWaliKelas && $kelasId > 0 && ! in_array($kelasId, $kelasIds, true)) {
            $kelasId = 0;
        }

        $kategoriStatus = $request->string('kategori_status')->trim()->value();
        $jenjang = $request->integer('jenjang');
        $kataKunci = $request->string('q')->trim()->value();
        $tab = $request->string('tab')->trim()->value() ?: 'monitoring';

        $batasPoinMaks = (int) (PengaturanSekolah::query()->value('poin_maksimal_tahunan') ?? 125);

        // 1. Query v_poin_pelanggaran_tahunan
        $queryPoin = DB::table('v_poin_pelanggaran_tahunan')
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran));

        if ($isWaliKelas) {
            if (empty($kelasIds)) {
                $queryPoin->whereRaw('1 = 0');
            } else {
                $queryPoin->whereIn('kelas_id', $kelasIds);
            }
        }

        if ($kelasId > 0) {
            $queryPoin->where('kelas_id', $kelasId);
        }

        if ($kategoriStatus !== '') {
            $queryPoin->where('kategori_status', $kategoriStatus);
        }

        if ($kataKunci !== '') {
            $queryPoin->where(function ($sub) use ($kataKunci): void {
                $sub->where('nama_siswa', 'like', "%{$kataKunci}%")
                    ->orWhere('nis', 'like', "%{$kataKunci}%");
            });
        }

        $daftarPoinTahunan = $queryPoin
            ->orderByDesc('total_poin')
            ->orderBy('nama_kelas')
            ->orderBy('nama_siswa')
            ->paginate(20, ['*'], 'page_poin')
            ->withQueryString();

        // 2. Query v_perlu_sanksi_poin (jenjang 30, 60, 75, 100, 125)
        $querySanksi = DB::table('v_perlu_sanksi_poin')
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran));

        if ($isWaliKelas) {
            if (empty($kelasIds)) {
                $querySanksi->whereRaw('1 = 0');
            } else {
                $querySanksi->whereIn('kelas_id', $kelasIds);
            }
        }

        if ($kelasId > 0) {
            $querySanksi->where('kelas_id', $kelasId);
        }

        if ($jenjang > 0) {
            $querySanksi->where('jenjang', $jenjang);
        }

        if ($kataKunci !== '') {
            $querySanksi->where(function ($sub) use ($kataKunci): void {
                $sub->where('nama_siswa', 'like', "%{$kataKunci}%")
                    ->orWhere('nis', 'like', "%{$kataKunci}%");
            });
        }

        $daftarPerluSanksi = $querySanksi
            ->orderByDesc('batas_poin')
            ->orderByDesc('total_poin')
            ->orderBy('nama_kelas')
            ->orderBy('nama_siswa')
            ->paginate(20, ['*'], 'page_sanksi')
            ->withQueryString();

        $aturanSanksi = AturanSanksiPoin::query()
            ->where('aktif', true)
            ->orderBy('batas_poin')
            ->get();

        return view('monitoring-poin.index', [
            'prefixRute' => $prefixRute,
            'labelPeran' => $labelPeran,
            'isWaliKelas' => $isWaliKelas,
            'daftarTahunAjaran' => $daftarTahunAjaran,
            'tahunAjaran' => $tahunAjaran,
            'daftarKelas' => $daftarKelas,
            'kelasId' => $kelasId,
            'kategoriStatus' => $kategoriStatus,
            'jenjang' => $jenjang,
            'kataKunci' => $kataKunci,
            'tab' => $tab,
            'batasPoinMaks' => $batasPoinMaks,
            'daftarPoinTahunan' => $daftarPoinTahunan,
            'daftarPerluSanksi' => $daftarPerluSanksi,
            'aturanSanksi' => $aturanSanksi,
        ]);
    }

    /**
     * Ambil daftar kelas sesuai peran aktif.
     *
     * @return Collection<int, Kelas>
     */
    private function daftarKelasSesuaiPeran(bool $isWaliKelas, ?int $guruId, string $tahunAjaran): Collection
    {
        return Kelas::query()
            ->when($tahunAjaran !== '', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
            ->when($isWaliKelas, function ($query) use ($guruId): void {
                if ($guruId) {
                    $query->where('wali_kelas_id', $guruId);
                } else {
                    $query->whereRaw('1 = 0');
                }
            })
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();
    }
}
