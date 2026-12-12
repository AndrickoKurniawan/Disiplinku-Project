<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\LogAktivitas;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;

trait BantuanAdmin
{
    /**
     * Catat perubahan data master ke tabel log_aktivitas.
     *
     * @param  array<string, mixed>|null  $dataLama
     * @param  array<string, mixed>|null  $dataBaru
     */
    protected function catat(
        string $aksi,
        string $modul,
        string $deskripsi,
        ?Model $model = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
    ): void {
        LogAktivitas::catat(
            aksi: $aksi,
            modul: $modul,
            deskripsi: $deskripsi,
            tabelReferensi: $model?->getTable(),
            referensiId: $model?->getKey() !== null ? (int) $model->getKey() : null,
            dataLama: $dataLama,
            dataBaru: $dataBaru,
        );
    }

    /**
     * Hapus data dengan aman; gagal dengan pesan ramah bila masih dipakai data lain.
     *
     * @param  array<string, mixed>  $dataLama
     */
    protected function hapusAman(
        Model $model,
        string $modul,
        string $label,
        string $rutePengalihan,
        array $dataLama,
    ): RedirectResponse {
        try {
            $model->delete();
        } catch (QueryException) {
            return redirect()->route($rutePengalihan)->with(
                'error',
                "{$label} tidak dapat dihapus karena masih digunakan oleh data lain. Nonaktifkan data tersebut sebagai alternatif.",
            );
        }

        $this->catat('HAPUS', $modul, "Menghapus {$label}.", $model, $dataLama, null);

        return redirect()->route($rutePengalihan)->with('success', "{$label} berhasil dihapus.");
    }

    /**
     * Daftar tahun ajaran unik dari tabel semester (terbaru lebih dulu).
     *
     * @return array<int, string>
     */
    protected function daftarTahunAjaran(): array
    {
        return Semester::query()
            ->select('tahun_ajaran')
            ->distinct()
            ->orderByDesc('tahun_ajaran')
            ->pluck('tahun_ajaran')
            ->all();
    }

    protected function semesterAktif(): ?Semester
    {
        return Semester::query()->where('aktif', true)->first();
    }
}
