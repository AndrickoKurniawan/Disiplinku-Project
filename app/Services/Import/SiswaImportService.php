<?php

namespace App\Services\Import;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class SiswaImportService extends ImportExcelService
{
    protected function kolom(): array
    {
        return [
            'nis' => ['nis', 'nomorinduksiswa', 'nomorinduk'],
            'nisn' => ['nisn'],
            'nama' => ['nama', 'namasiswa', 'namalengkap', 'namapesertadidik'],
            'jk' => ['lp', 'jk', 'jeniskelamin', 'gender'],
            'tempat_lahir' => ['tempatlahir', 'tmplahir'],
            'tanggal_lahir' => ['tanggallahir', 'tgllahir'],
            'nama_ortu' => ['namaortu', 'namaorangtua', 'namaorangtuawali', 'namaayah', 'namawali'],
            'no_hp_ortu' => ['nohportu', 'nohporangtua', 'nohp', 'nomorhp', 'nomorhporangtua', 'telepon', 'nohpwali'],
            'alamat' => ['alamat', 'alamatlengkap'],
        ];
    }

    protected function kolomWajib(): array
    {
        return ['nis', 'nama'];
    }

    /**
     * Impor data siswa dari berkas Excel; baris bermasalah dilewati dan dilaporkan.
     *
     * @return array{total: int, berhasil: int, gagal: int, baris_berhasil: array<int, array<string, mixed>>, baris_gagal: array<int, array<string, mixed>>}
     */
    public function impor(string $jalurBerkas, ?Kelas $kelas = null): array
    {
        $baris = $this->bacaBaris($jalurBerkas);
        $laporan = $this->laporanKosong();
        $laporan['total'] = count($baris);

        $nisAda = Siswa::query()->pluck('nis')->flip();
        $nisnAda = Siswa::query()->whereNotNull('nisn')->pluck('nisn')->flip();
        $nisDiBerkas = [];
        $nisnDiBerkas = [];

        DB::transaction(function () use ($baris, $kelas, $nisAda, $nisnAda, &$nisDiBerkas, &$nisnDiBerkas, &$laporan): void {
            foreach ($baris as $nomor => $data) {
                $nis = $this->teks($data['nis'] ?? null);
                $nisn = $this->teks($data['nisn'] ?? null);
                $nama = $this->teks($data['nama'] ?? null);
                $jk = $this->normalisasiJenisKelamin($this->teks($data['jk'] ?? null));
                [$tanggalValid, $tanggalLahir] = $this->tanggal($data['tanggal_lahir'] ?? null);
                $noHp = $this->teks($data['no_hp_ortu'] ?? null);

                $galat = [];

                if ($nis === null) {
                    $galat[] = 'NIS kosong';
                } elseif (strlen($nis) > 30) {
                    $galat[] = 'NIS melebihi 30 karakter';
                } elseif ($nisAda->has($nis)) {
                    $galat[] = 'NIS sudah terdaftar di database';
                } elseif (isset($nisDiBerkas[$nis])) {
                    $galat[] = "NIS ganda dalam berkas (sama dengan baris {$nisDiBerkas[$nis]})";
                }

                if ($nisn !== null) {
                    if (strlen($nisn) > 20) {
                        $galat[] = 'NISN melebihi 20 karakter';
                    } elseif ($nisnAda->has($nisn)) {
                        $galat[] = 'NISN sudah terdaftar di database';
                    } elseif (isset($nisnDiBerkas[$nisn])) {
                        $galat[] = "NISN ganda dalam berkas (sama dengan baris {$nisnDiBerkas[$nisn]})";
                    }
                }

                if ($nama === null) {
                    $galat[] = 'Nama kosong';
                } elseif (strlen($nama) > 150) {
                    $galat[] = 'Nama melebihi 150 karakter';
                }

                if ($jk === null) {
                    $galat[] = 'Jenis kelamin harus L atau P';
                }

                if (! $tanggalValid) {
                    $galat[] = 'Format tanggal lahir tidak valid (gunakan DD/MM/YYYY)';
                }

                if ($noHp !== null && strlen($noHp) > 25) {
                    $galat[] = 'No. HP orang tua melebihi 25 karakter';
                }

                if ($galat === []) {
                    try {
                        DB::transaction(function () use ($nis, $nisn, $nama, $jk, $tanggalLahir, $noHp, $data, $kelas): void {
                            $siswa = Siswa::query()->create([
                                'nis' => $nis,
                                'nisn' => $nisn,
                                'nama_siswa' => $nama,
                                'jenis_kelamin' => $jk,
                                'tempat_lahir' => $this->teks($data['tempat_lahir'] ?? null),
                                'tanggal_lahir' => $tanggalLahir,
                                'nama_ortu' => $this->teks($data['nama_ortu'] ?? null),
                                'no_hp_ortu' => $noHp,
                                'alamat' => $this->teks($data['alamat'] ?? null),
                                'status_siswa' => 'aktif',
                            ]);

                            if ($kelas !== null) {
                                AnggotaKelas::query()->create([
                                    'kelas_id' => $kelas->id,
                                    'siswa_id' => $siswa->id,
                                    'tahun_ajaran' => $kelas->tahun_ajaran,
                                    'aktif' => true,
                                ]);
                            }
                        });
                    } catch (QueryException) {
                        $galat[] = 'Gagal disimpan ke database (data tidak valid)';
                    }
                }

                if ($galat === []) {
                    $nisDiBerkas[$nis] = $nomor;
                    if ($nisn !== null) {
                        $nisnDiBerkas[$nisn] = $nomor;
                    }
                    $laporan['berhasil']++;
                    $laporan['baris_berhasil'][] = ['baris' => $nomor, 'nis' => $nis, 'nama' => $nama, 'keterangan' => $kelas ? "Ditempatkan di kelas {$kelas->nama_kelas}" : 'Tersimpan'];

                    continue;
                }

                $laporan['gagal']++;
                $laporan['baris_gagal'][] = ['baris' => $nomor, 'nis' => $nis, 'nama' => $nama, 'alasan' => implode('; ', $galat)];
            }
        });

        return $laporan;
    }

    private function normalisasiJenisKelamin(?string $nilai): ?string
    {
        return match (strtolower((string) $nilai)) {
            'l', 'lk', 'laki-laki', 'laki laki', 'laki', 'pria' => 'L',
            'p', 'pr', 'perempuan', 'wanita' => 'P',
            default => null,
        };
    }
}
