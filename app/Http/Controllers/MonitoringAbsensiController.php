<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PengaturanSekolah;
use App\Models\Semester;
use Illuminate\Http\Request;
use App\Support\SqlView;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonitoringAbsensiController extends Controller
{
    /**
     * Monitoring persentase kehadiran per mapel (dari v_rekap_mapel_semester).
     * Dibatasi ke kelas binaan untuk wali_kelas, atau seluruh sekolah untuk bk.
     */
    public function monitoring(Request $request): View
    {
        $konteks = $this->konteksPeran($request);
        $daftarSemester = Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
        $semesterAktif = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));

        $daftarKelas = $this->daftarKelasSesuaiPeran($konteks['isWaliKelas'], $request->user()->guru_id);
        $kelasIds = $daftarKelas->pluck('id')->all();

        $kelasId = $request->integer('kelas_id');
        if ($konteks['isWaliKelas'] && $kelasId > 0 && ! in_array($kelasId, $kelasIds, true)) {
            $kelasId = 0;
        }

        $mapelId = $request->integer('mapel_id');
        $hanyaRendah = $request->boolean('hanya_rendah');
        $batasHadirMin = (int) (PengaturanSekolah::query()->value('batas_hadir_min_persen') ?? 75);

        $query = SqlView::table('v_rekap_mapel_semester')
            ->where('semester_id', $semesterId);

        if ($konteks['isWaliKelas']) {
            if (empty($kelasIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('kelas_id', $kelasIds);
            }
        }

        if ($kelasId > 0) {
            $query->where('kelas_id', $kelasId);
        }

        if ($mapelId > 0) {
            $query->where('mapel_id', $mapelId);
        }

        if ($hanyaRendah) {
            $query->where('persentase_hadir', '<', $batasHadirMin);
        }

        $rekapList = $query
            ->orderBy('nama_kelas')
            ->orderBy('nama_siswa')
            ->orderBy('nama_mapel')
            ->paginate(25)
            ->withQueryString();

        return view('monitoring-absensi.monitoring', [
            'prefixRute' => $konteks['prefixRute'],
            'labelPeran' => $konteks['labelPeran'],
            'isWaliKelas' => $konteks['isWaliKelas'],
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterId,
            'daftarKelas' => $daftarKelas,
            'kelasId' => $kelasId,
            'daftarMapel' => Mapel::query()->where('aktif', true)->orderBy('nama_mapel')->get(),
            'mapelId' => $mapelId,
            'hanyaRendah' => $hanyaRendah,
            'batasHadirMin' => $batasHadirMin,
            'rekapList' => $rekapList,
        ]);
    }

    /**
     * Daftar siswa yang memenuhi syarat SP jalur Alfa (dari v_perlu_sp).
     */
    public function perluSp(Request $request): View
    {
        $konteks = $this->konteksPeran($request);
        $daftarSemester = Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
        $semesterAktif = $daftarSemester->firstWhere('aktif', true) ?? $daftarSemester->first();
        $semesterId = (int) ($request->integer('semester_id') ?: ($semesterAktif?->id ?? 0));

        $daftarKelas = $this->daftarKelasSesuaiPeran($konteks['isWaliKelas'], $request->user()->guru_id);
        $kelasIds = $daftarKelas->pluck('id')->all();

        $kelasId = $request->integer('kelas_id');
        if ($konteks['isWaliKelas'] && $kelasId > 0 && ! in_array($kelasId, $kelasIds, true)) {
            $kelasId = 0;
        }

        $query = SqlView::table('v_perlu_sp')
            ->where('semester_id', $semesterId);

        if ($konteks['isWaliKelas']) {
            if (empty($kelasIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('kelas_id', $kelasIds);
            }
        }

        if ($kelasId > 0) {
            $query->where('kelas_id', $kelasId);
        }

        $daftarPerluSp = $query
            ->orderByDesc('tingkat_sp')
            ->orderByDesc('total_alfa')
            ->orderBy('nama_kelas')
            ->orderBy('nama_siswa')
            ->paginate(25)
            ->withQueryString();

        return view('monitoring-absensi.perlu-sp', [
            'prefixRute' => $konteks['prefixRute'],
            'labelPeran' => $konteks['labelPeran'],
            'isWaliKelas' => $konteks['isWaliKelas'],
            'daftarSemester' => $daftarSemester,
            'semesterId' => $semesterId,
            'daftarKelas' => $daftarKelas,
            'kelasId' => $kelasId,
            'daftarPerluSp' => $daftarPerluSp,
        ]);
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
     * @return \Illuminate\Support\Collection<int, Kelas>
     */
    private function daftarKelasSesuaiPeran(bool $isWaliKelas, ?int $guruId)
    {
        $query = Kelas::query()->where('aktif', true)->orderBy('tingkat')->orderBy('nama_kelas');

        if ($isWaliKelas) {
            if ($guruId === null) {
                return collect();
            }
            $query->where('wali_kelas_id', $guruId);
        }

        return $query->get();
    }
}
