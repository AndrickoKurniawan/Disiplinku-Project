<?php

namespace App\Services;

use Illuminate\Support\Collection;
use App\Support\SqlView;
use Illuminate\Support\Facades\DB;

class HitungSpService
{
    /**
     * Evaluasi apakah siswa memenuhi syarat SP Jalur Alfa per mata pelajaran (dari v_perlu_sp).
     *
     * @return object|null
     */
    public function evaluasiAlfaPerMapel(int $siswaId, int $mapelId, int $semesterId): ?object
    {
        return SqlView::table('v_perlu_sp')
            ->where('siswa_id', $siswaId)
            ->where('mapel_id', $mapelId)
            ->where('semester_id', $semesterId)
            ->orderByDesc('tingkat_sp')
            ->first();
    }

    /**
     * Evaluasi apakah siswa memenuhi syarat Sanksi/SP Jalur Poin tahunan (dari v_perlu_sanksi_poin).
     *
     * @return object|null
     */
    public function evaluasiPoinTahunan(int $siswaId, string $tahunAjaran): ?object
    {
        return SqlView::table('v_perlu_sanksi_poin')
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran', $tahunAjaran)
            ->orderByDesc('batas_poin')
            ->first();
    }

    /**
     * Daftar kandidat siswa yang memenuhi syarat penerbitan SP Jalur Alfa.
     *
     * @param  array<int, int>|null  $batasanKelasIds
     * @return Collection<int, object>
     */
    public function daftarKandidatAlfa(int $semesterId, ?array $batasanKelasIds = null, ?int $filterKelasId = null): Collection
    {
        $query = SqlView::table('v_perlu_sp')
            ->where('semester_id', $semesterId);

        if ($batasanKelasIds !== null) {
            if (empty($batasanKelasIds)) {
                return collect();
            }
            $query->whereIn('kelas_id', $batasanKelasIds);
        }

        if ($filterKelasId !== null && $filterKelasId > 0) {
            $query->where('kelas_id', $filterKelasId);
        }

        return $query
            ->orderByDesc('tingkat_sp')
            ->orderByDesc('total_alfa')
            ->orderBy('nama_kelas')
            ->orderBy('nama_siswa')
            ->get();
    }

    /**
     * Daftar kandidat siswa yang memenuhi syarat penerbitan SP / Sanksi Jalur Poin Tahunan.
     *
     * @param  array<int, int>|null  $batasanKelasIds
     * @return Collection<int, object>
     */
    public function daftarKandidatPoin(string $tahunAjaran, ?array $batasanKelasIds = null, ?int $filterKelasId = null): Collection
    {
        if (trim($tahunAjaran) === '') {
            return collect();
        }

        $query = SqlView::table('v_perlu_sanksi_poin')
            ->where('tahun_ajaran', $tahunAjaran);

        if ($batasanKelasIds !== null) {
            if (empty($batasanKelasIds)) {
                return collect();
            }
            $query->whereIn('kelas_id', $batasanKelasIds);
        }

        if ($filterKelasId !== null && $filterKelasId > 0) {
            $query->where('kelas_id', $filterKelasId);
        }

        return $query
            ->orderByDesc('batas_poin')
            ->orderByDesc('total_poin')
            ->orderBy('nama_kelas')
            ->orderBy('nama_siswa')
            ->get();
    }
}
