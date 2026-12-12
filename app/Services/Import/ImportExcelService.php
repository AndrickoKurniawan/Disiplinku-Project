<?php

namespace App\Services\Import;

use Carbon\Carbon;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

/**
 * Dasar pembacaan berkas Excel (.xlsx/.xls) berbasis PhpSpreadsheet dengan pemetaan judul kolom fleksibel.
 */
abstract class ImportExcelService
{
    /**
     * Kolom kanonik beserta alias judul (sudah dinormalisasi: huruf kecil tanpa simbol).
     *
     * @return array<string, array<int, string>>
     */
    abstract protected function kolom(): array;

    /**
     * Kolom kanonik yang minimal harus ada agar baris dianggap sebagai baris judul.
     *
     * @return array<int, string>
     */
    abstract protected function kolomWajib(): array;

    /**
     * @return array<int, array<string, mixed>> baris data dengan kunci nomor baris Excel
     */
    protected function bacaBaris(string $jalur): array
    {
        $pembaca = IOFactory::createReaderForFile($jalur);
        $pembaca->setReadDataOnly(true);
        $lembar = $pembaca->load($jalur)->getSheet(0);
        $semua = $lembar->toArray(null, true, false, false);

        $petaKolom = null;
        $barisJudul = null;

        foreach (array_slice($semua, 0, 15, true) as $indeks => $baris) {
            $peta = $this->petakanJudul($baris);
            if (count(array_intersect($this->kolomWajib(), array_keys($peta))) === count($this->kolomWajib())) {
                $petaKolom = $peta;
                $barisJudul = $indeks;
                break;
            }
        }

        if ($petaKolom === null) {
            throw new InvalidArgumentException('Baris judul kolom tidak ditemukan. Gunakan template resmi dan pastikan kolom wajib tersedia.');
        }

        $hasil = [];
        foreach ($semua as $indeks => $baris) {
            if ($indeks <= $barisJudul) {
                continue;
            }

            $data = [];
            foreach ($petaKolom as $kanonik => $posisi) {
                $data[$kanonik] = $baris[$posisi] ?? null;
            }

            if (collect($data)->every(fn ($nilai) => $nilai === null || trim((string) $nilai) === '')) {
                continue;
            }

            $hasil[$indeks + 1] = $data;
        }

        return $hasil;
    }

    /**
     * @param  array<int, mixed>  $baris
     * @return array<string, int>
     */
    private function petakanJudul(array $baris): array
    {
        $peta = [];

        foreach ($baris as $posisi => $sel) {
            if ($sel === null) {
                continue;
            }

            $judul = preg_replace('/[^a-z0-9]/', '', strtolower((string) $sel));

            foreach ($this->kolom() as $kanonik => $alias) {
                if (! isset($peta[$kanonik]) && in_array($judul, $alias, true)) {
                    $peta[$kanonik] = $posisi;
                    break;
                }
            }
        }

        return $peta;
    }

    protected function teks(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        if (is_float($nilai) && floor($nilai) === $nilai) {
            $nilai = sprintf('%.0f', $nilai);
        }

        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }

    /**
     * @return array{0: bool, 1: ?string} [valid, tanggal Y-m-d]
     */
    protected function tanggal(mixed $nilai): array
    {
        if ($nilai === null || trim((string) $nilai) === '') {
            return [true, null];
        }

        try {
            if (is_numeric($nilai)) {
                return [true, Date::excelToDateTimeObject((float) $nilai)->format('Y-m-d')];
            }

            $teks = trim((string) $nilai);
            foreach (['d/m/Y', 'j/n/Y', 'd-m-Y', 'j-n-Y', 'Y-m-d', 'Y/m/d', 'd/m/y', 'd.m.Y'] as $format) {
                try {
                    $tanggal = Carbon::createFromFormat('!'.$format, $teks);
                    if ($tanggal !== false && $tanggal->format($format) === $teks) {
                        return [true, $tanggal->format('Y-m-d')];
                    }
                } catch (Throwable) {
                    continue;
                }
            }
        } catch (Throwable) {
            // jatuh ke hasil tidak valid di bawah
        }

        return [false, null];
    }

    /**
     * @return array{total: int, berhasil: int, gagal: int, baris_berhasil: array<int, array<string, mixed>>, baris_gagal: array<int, array<string, mixed>>}
     */
    protected function laporanKosong(): array
    {
        return ['total' => 0, 'berhasil' => 0, 'gagal' => 0, 'baris_berhasil' => [], 'baris_gagal' => []];
    }
}
