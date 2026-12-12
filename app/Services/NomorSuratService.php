<?php

namespace App\Services;

use App\Models\NomorSuratCounter;
use App\Models\PengaturanSekolah;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class NomorSuratService
{
    public const JENIS_SP = 'SP';

    public const JENIS_PANGGILAN = 'PANGGILAN';

    public const JENIS_PERJANJIAN = 'PERJANJIAN';

    /**
     * Pemetaan bulan numerik (1-12) ke angka Romawi.
     *
     * @var array<int, string>
     */
    private const BULAN_ROMAWI = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    /**
     * Generate nomor surat otomatis secara atomik menggunakan DB::transaction dan lockForUpdate()
     * agar nomor urut per jenis_surat dan tahun tidak pernah bentrok.
     *
     * Format baku: {kode_klasifikasi}/{001}/{kode_surat}/{RomawiBulan}/{Tahun}
     * Contoh: 421.3/001/SMPN2SA/XII/2026
     */
    public function generate(string $jenisSurat, CarbonInterface|string|null $tanggal = null): string
    {
        $jenis = strtoupper(trim($jenisSurat));
        $momen = $this->parseTanggal($tanggal);
        $tahun = (int) $momen->year;
        $bulan = (int) $momen->month;

        return DB::transaction(function () use ($jenis, $tahun, $bulan): string {
            $pengaturan = PengaturanSekolah::query()->first();
            $kodeSurat = trim((string) ($pengaturan?->kode_surat ?: 'SMPN2SA'));
            $kodeKlasifikasiDefault = trim((string) ($pengaturan?->kode_klasifikasi_surat ?: '421.3'));

            $counter = NomorSuratCounter::query()
                ->where('jenis_surat', $jenis)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            if ($counter === null) {
                NomorSuratCounter::query()->insertOrIgnore([
                    'jenis_surat' => $jenis,
                    'tahun' => $tahun,
                    'kode_klasifikasi' => $kodeKlasifikasiDefault,
                    'nomor_terakhir' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $counter = NomorSuratCounter::query()
                    ->where('jenis_surat', $jenis)
                    ->where('tahun', $tahun)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $nomorUrutBaru = ((int) $counter->nomor_terakhir) + 1;
            $counter->update([
                'nomor_terakhir' => $nomorUrutBaru,
            ]);

            $kodeKlasifikasi = trim((string) ($counter->kode_klasifikasi ?: $kodeKlasifikasiDefault));

            return $this->formatNomor($kodeKlasifikasi, $nomorUrutBaru, $kodeSurat, $bulan, $tahun);
        });
    }

    /**
     * Pratinjau estimasi nomor surat berikutnya tanpa menaikkan counter di database.
     */
    public function previewBerikutnya(string $jenisSurat, CarbonInterface|string|null $tanggal = null): string
    {
        $jenis = strtoupper(trim($jenisSurat));
        $momen = $this->parseTanggal($tanggal);
        $tahun = (int) $momen->year;
        $bulan = (int) $momen->month;

        $pengaturan = PengaturanSekolah::query()->first();
        $kodeSurat = trim((string) ($pengaturan?->kode_surat ?: 'SMPN2SA'));
        $kodeKlasifikasiDefault = trim((string) ($pengaturan?->kode_klasifikasi_surat ?: '421.3'));

        $counter = NomorSuratCounter::query()
            ->where('jenis_surat', $jenis)
            ->where('tahun', $tahun)
            ->first();

        $nomorBerikutnya = ((int) ($counter?->nomor_terakhir ?? 0)) + 1;
        $kodeKlasifikasi = trim((string) ($counter?->kode_klasifikasi ?: $kodeKlasifikasiDefault));

        return $this->formatNomor($kodeKlasifikasi, $nomorBerikutnya, $kodeSurat, $bulan, $tahun);
    }

    /**
     * Konversi bulan (1-12) ke angka Romawi.
     */
    public static function bulanKeRomawi(int $bulan): string
    {
        return self::BULAN_ROMAWI[$bulan] ?? 'I';
    }

    private function formatNomor(
        string $kodeKlasifikasi,
        int $nomorUrut,
        string $kodeSurat,
        int $bulan,
        int $tahun,
    ): string {
        $urutTigaDigit = str_pad((string) $nomorUrut, 3, '0', STR_PAD_LEFT);
        $romawi = self::bulanKeRomawi($bulan);

        return "{$kodeKlasifikasi}/{$urutTigaDigit}/{$kodeSurat}/{$romawi}/{$tahun}";
    }

    private function parseTanggal(CarbonInterface|string|null $tanggal): CarbonInterface
    {
        if ($tanggal instanceof CarbonInterface) {
            return $tanggal;
        }

        if (is_string($tanggal) && trim($tanggal) !== '') {
            return Carbon::parse($tanggal);
        }

        return now();
    }
}
