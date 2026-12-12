<?php

namespace App\Services\Import;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class AnggotaKelasImportService extends ImportExcelService
{
    protected function kolom(): array
    {
        return [
            'nis' => ['nis', 'nomorinduksiswa', 'nomorinduk'],
            'nisn' => ['nisn'],
            'nama' => ['nama', 'namasiswa', 'namalengkap'],
            'kelas' => ['kelas', 'namakelas', 'rombel', 'rombonganbelajar'],
        ];
    }

    protected function kolomWajib(): array
    {
        return ['kelas'];
    }

    /**
     * Tempatkan siswa ke kelas pada tahun ajaran terpilih berdasarkan NIS/NISN dan nama kelas.
     *
     * @return array{total: int, berhasil: int, gagal: int, baris_berhasil: array<int, array<string, mixed>>, baris_gagal: array<int, array<string, mixed>>}
     */
    public function impor(string $jalurBerkas, string $tahunAjaran): array
    {
        $baris = $this->bacaBaris($jalurBerkas);
        $laporan = $this->laporanKosong();
        $laporan['total'] = count($baris);

        $petaKelas = Kelas::query()
            ->where('tahun_ajaran', $tahunAjaran)
            ->get()
            ->keyBy(fn (Kelas $k) => $this->kunci($k->nama_kelas));

        $sudahDitempatkan = AnggotaKelas::query()
            ->where('tahun_ajaran', $tahunAjaran)
            ->with('kelas:id,nama_kelas')
            ->get()
            ->mapWithKeys(fn (AnggotaKelas $a) => [$a->siswa_id => $a->kelas?->nama_kelas]);

        $siswaPerNis = Siswa::query()->get(['id', 'nis', 'nisn', 'nama_siswa'])->keyBy('nis');
        $siswaPerNisn = $siswaPerNis->filter(fn (Siswa $s) => $s->nisn !== null)->keyBy('nisn');

        DB::transaction(function () use ($baris, $tahunAjaran, $petaKelas, &$sudahDitempatkan, $siswaPerNis, $siswaPerNisn, &$laporan): void {
            foreach ($baris as $nomor => $data) {
                $nis = $this->teks($data['nis'] ?? null);
                $nisn = $this->teks($data['nisn'] ?? null);
                $namaKelas = $this->teks($data['kelas'] ?? null);
                $galat = [];
                $siswa = null;
                $kelas = null;

                if ($nis === null && $nisn === null) {
                    $galat[] = 'NIS atau NISN wajib diisi';
                } else {
                    $siswa = ($nis !== null ? $siswaPerNis->get($nis) : null) ?? ($nisn !== null ? $siswaPerNisn->get($nisn) : null);
                    if ($siswa === null) {
                        $galat[] = 'Siswa dengan NIS/NISN tersebut tidak ditemukan';
                    } elseif ($nis !== null && $nisn !== null && $siswa->nis !== $nis) {
                        $galat[] = 'NIS dan NISN merujuk pada siswa yang berbeda';
                    }
                }

                if ($namaKelas === null) {
                    $galat[] = 'Nama kelas kosong';
                } else {
                    $kelas = $petaKelas->get($this->kunci($namaKelas));
                    if ($kelas === null) {
                        $galat[] = "Kelas \"{$namaKelas}\" tidak ditemukan pada tahun ajaran {$tahunAjaran}";
                    }
                }

                if ($galat === [] && $siswa !== null && $kelas !== null) {
                    if ($sudahDitempatkan->has($siswa->id)) {
                        $galat[] = "Siswa sudah ditempatkan di kelas {$sudahDitempatkan->get($siswa->id)} pada tahun ajaran {$tahunAjaran}";
                    } else {
                        try {
                            AnggotaKelas::query()->create([
                                'kelas_id' => $kelas->id,
                                'siswa_id' => $siswa->id,
                                'tahun_ajaran' => $tahunAjaran,
                                'aktif' => true,
                            ]);
                            $sudahDitempatkan->put($siswa->id, $kelas->nama_kelas);
                        } catch (QueryException) {
                            $galat[] = 'Gagal disimpan ke database (kemungkinan data ganda)';
                        }
                    }
                }

                if ($galat === []) {
                    $laporan['berhasil']++;
                    $laporan['baris_berhasil'][] = ['baris' => $nomor, 'nis' => $siswa->nis, 'nama' => $siswa->nama_siswa, 'keterangan' => "Ditempatkan di kelas {$kelas->nama_kelas}"];

                    continue;
                }

                $laporan['gagal']++;
                $laporan['baris_gagal'][] = ['baris' => $nomor, 'nis' => $nis ?? $nisn, 'nama' => $siswa?->nama_siswa ?? $this->teks($data['nama'] ?? null), 'alasan' => implode('; ', $galat)];
            }
        });

        return $laporan;
    }

    private function kunci(string $nama): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($nama));
    }
}
