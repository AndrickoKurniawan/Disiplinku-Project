<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\JenisPelanggaran;
use App\Models\Kasus;
use App\Models\KasusSiswa;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengampu;
use App\Models\Pertemuan;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;

class MasterAkademikSeeder extends Seeder
{
    /**
     * Seed semester aktif, data guru, 5 akun user demo (termasuk multi-role), kelas, mapel, siswa, dan pengampu.
     */
    public function run(): void
    {
        $semesterAktif = Semester::updateOrCreate(
            [
                'tahun_ajaran' => '2026/2027',
                'semester' => 'ganjil',
            ],
            [
                'nama_semester' => '2026/2027 Ganjil',
                'tanggal_mulai' => '2026-07-13',
                'tanggal_selesai' => '2026-12-19',
                'aktif' => true,
            ]
        );

        Semester::updateOrCreate(
            [
                'tahun_ajaran' => '2026/2027',
                'semester' => 'genap',
            ],
            [
                'nama_semester' => '2026/2027 Genap',
                'tanggal_mulai' => '2027-01-04',
                'tanggal_selesai' => '2027-06-26',
                'aktif' => false,
            ]
        );

        $guruKepsek = Guru::updateOrCreate(
            ['nip' => '197405121999031004'],
            [
                'nuptk' => '5844752654200012',
                'nama_lengkap' => 'H. Syafrizal, S.Pd., M.M.',
                'jenis_kelamin' => 'L',
                'no_hp' => '081276001101',
                'email' => 'syafrizal@smpn2sungaiapit.sch.id',
                'jabatan' => 'Kepala Sekolah',
                'aktif' => true,
            ]
        );

        $guruBk = Guru::updateOrCreate(
            ['nip' => '198608192011022002'],
            [
                'nuptk' => '2151764665300023',
                'nama_lengkap' => 'Dra. Hj. Nurhayati, S.Psi.',
                'jenis_kelamin' => 'P',
                'no_hp' => '081276001102',
                'email' => 'nurhayati.bk@smpn2sungaiapit.sch.id',
                'jabatan' => 'Guru BK',
                'aktif' => true,
            ]
        );

        $guruMultiRole = Guru::updateOrCreate(
            ['nip' => '198903142015031005'],
            [
                'nuptk' => '4646767668130042',
                'nama_lengkap' => 'Rizki Pratama, S.Pd.',
                'jenis_kelamin' => 'L',
                'no_hp' => '081276001103',
                'email' => 'rizki.matematika@smpn2sungaiapit.sch.id',
                'jabatan' => 'Guru Matematika & Wali Kelas VII-A',
                'aktif' => true,
            ]
        );

        $guruMapelMurni = Guru::updateOrCreate(
            ['nip' => '199111252019032008'],
            [
                'nuptk' => '7457769670230053',
                'nama_lengkap' => 'Siti Aminah, S.Pd.',
                'jenis_kelamin' => 'P',
                'no_hp' => '081276001104',
                'email' => 'siti.bindo@smpn2sungaiapit.sch.id',
                'jabatan' => 'Guru Bahasa Indonesia',
                'aktif' => true,
            ]
        );

        $guruWali8A = Guru::updateOrCreate(
            ['nip' => '198807082014031003'],
            [
                'nuptk' => '1040766667130061',
                'nama_lengkap' => 'Hendri Saputra, S.Pd.',
                'jenis_kelamin' => 'L',
                'no_hp' => '081276001105',
                'email' => 'hendri.ipa@smpn2sungaiapit.sch.id',
                'jabatan' => 'Guru IPA & Wali Kelas VIII-A',
                'aktif' => true,
            ]
        );

        $daftarAkunDemo = [
            [
                'username' => 'admin',
                'guru_id' => null,
                'nama_lengkap' => 'Administrator Sistem',
                'email' => 'admin@smpn2sungaiapit.sch.id',
                'role' => 'admin',
                'roles' => ['admin'],
            ],
            [
                'username' => 'kepsek',
                'guru_id' => $guruKepsek->id,
                'nama_lengkap' => $guruKepsek->nama_lengkap,
                'email' => $guruKepsek->email,
                'role' => 'kepala_sekolah',
                'roles' => ['kepala_sekolah'],
            ],
            [
                'username' => 'gurubk',
                'guru_id' => $guruBk->id,
                'nama_lengkap' => $guruBk->nama_lengkap,
                'email' => $guruBk->email,
                'role' => 'bk',
                'roles' => ['bk'],
            ],
            [
                'username' => 'gurumapel',
                'guru_id' => $guruMapelMurni->id,
                'nama_lengkap' => $guruMapelMurni->nama_lengkap,
                'email' => $guruMapelMurni->email,
                'role' => 'guru_mapel',
                'roles' => ['guru_mapel'],
            ],
            [
                'username' => 'walikelas',
                'guru_id' => $guruMultiRole->id,
                'nama_lengkap' => $guruMultiRole->nama_lengkap,
                'email' => $guruMultiRole->email,
                'role' => 'guru_mapel',
                'roles' => ['guru_mapel', 'wali_kelas'],
            ],
        ];

        $userMap = [];

        foreach ($daftarAkunDemo as $akun) {
            $user = User::updateOrCreate(
                ['username' => $akun['username']],
                [
                    'guru_id' => $akun['guru_id'],
                    'nama_lengkap' => $akun['nama_lengkap'],
                    'email' => $akun['email'],
                    'password_hash' => 'password123',
                    'role' => $akun['role'],
                    'wajib_ganti_password' => false,
                    'password_diubah_pada' => now(),
                    'aktif' => true,
                ]
            );

            $user->roles()->delete();

            foreach ($akun['roles'] as $namaRole) {
                UserRole::create([
                    'user_id' => $user->id,
                    'role' => $namaRole,
                ]);
            }

            $userMap[$akun['username']] = $user;
        }

        $kelas7A = Kelas::updateOrCreate(
            ['tahun_ajaran' => '2026/2027', 'nama_kelas' => 'VII-A'],
            [
                'tingkat' => 7,
                'wali_kelas_id' => $guruMultiRole->id,
                'aktif' => true,
            ]
        );

        $kelas8A = Kelas::updateOrCreate(
            ['tahun_ajaran' => '2026/2027', 'nama_kelas' => 'VIII-A'],
            [
                'tingkat' => 8,
                'wali_kelas_id' => $guruWali8A->id,
                'aktif' => true,
            ]
        );

        Kelas::updateOrCreate(
            ['tahun_ajaran' => '2026/2027', 'nama_kelas' => 'IX-A'],
            [
                'tingkat' => 9,
                'wali_kelas_id' => null,
                'aktif' => true,
            ]
        );

        $daftarMapel = [
            ['kode_mapel' => 'MTK', 'nama_mapel' => 'Matematika', 'kelompok' => 'Umum', 'kkm' => 75],
            ['kode_mapel' => 'BIN', 'nama_mapel' => 'Bahasa Indonesia', 'kelompok' => 'Umum', 'kkm' => 75],
            ['kode_mapel' => 'IPA', 'nama_mapel' => 'Ilmu Pengetahuan Alam', 'kelompok' => 'Umum', 'kkm' => 75],
            ['kode_mapel' => 'ING', 'nama_mapel' => 'Bahasa Inggris', 'kelompok' => 'Umum', 'kkm' => 75],
            ['kode_mapel' => 'IPS', 'nama_mapel' => 'Ilmu Pengetahuan Sosial', 'kelompok' => 'Umum', 'kkm' => 75],
            ['kode_mapel' => 'PKN', 'nama_mapel' => 'Pendidikan Pancasila', 'kelompok' => 'Umum', 'kkm' => 78],
        ];

        $mapelRecords = [];

        foreach ($daftarMapel as $itemMapel) {
            $mapelRecords[$itemMapel['kode_mapel']] = Mapel::updateOrCreate(
                ['kode_mapel' => $itemMapel['kode_mapel']],
                [
                    'nama_mapel' => $itemMapel['nama_mapel'],
                    'kelompok' => $itemMapel['kelompok'],
                    'kkm' => $itemMapel['kkm'],
                    'aktif' => true,
                ]
            );
        }

        $pengampuMtk7A = Pengampu::updateOrCreate(
            [
                'kelas_id' => $kelas7A->id,
                'mapel_id' => $mapelRecords['MTK']->id,
                'semester_id' => $semesterAktif->id,
            ],
            [
                'guru_id' => $guruMultiRole->id,
                'jam_per_minggu' => 5,
                'aktif' => true,
            ]
        );

        Pengampu::updateOrCreate(
            [
                'kelas_id' => $kelas7A->id,
                'mapel_id' => $mapelRecords['BIN']->id,
                'semester_id' => $semesterAktif->id,
            ],
            [
                'guru_id' => $guruMapelMurni->id,
                'jam_per_minggu' => 6,
                'aktif' => true,
            ]
        );

        Pengampu::updateOrCreate(
            [
                'kelas_id' => $kelas8A->id,
                'mapel_id' => $mapelRecords['MTK']->id,
                'semester_id' => $semesterAktif->id,
            ],
            [
                'guru_id' => $guruMultiRole->id,
                'jam_per_minggu' => 5,
                'aktif' => true,
            ]
        );

        Pengampu::updateOrCreate(
            [
                'kelas_id' => $kelas8A->id,
                'mapel_id' => $mapelRecords['IPA']->id,
                'semester_id' => $semesterAktif->id,
            ],
            [
                'guru_id' => $guruWali8A->id,
                'jam_per_minggu' => 5,
                'aktif' => true,
            ]
        );

        $daftarSiswa7A = [
            ['nis' => '26001', 'nisn' => '0134500001', 'nama_siswa' => 'Ahmad Fauzan', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2013-04-12', 'nama_ortu' => 'Zulkifli', 'no_hp_ortu' => '081371100001', 'alamat' => 'Jl. Nurdin Kampung Lelang, Kec. Sungai Apit'],
            ['nis' => '26002', 'nisn' => '0134500002', 'nama_siswa' => 'Aisyah Putri Ramadhani', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2013-07-21', 'nama_ortu' => 'Syamsul Bahri', 'no_hp_ortu' => '081371100002', 'alamat' => 'Kampung Lelang, Kec. Sungai Apit'],
            ['nis' => '26003', 'nisn' => '0134500003', 'nama_siswa' => 'Dimas Saputra', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2013-02-09', 'nama_ortu' => 'Mulyadi', 'no_hp_ortu' => '081371100003', 'alamat' => 'Kampung Mengkapan, Kec. Sungai Apit'],
            ['nis' => '26004', 'nisn' => '0134500004', 'nama_siswa' => 'Muhammad Iqbal', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2013-10-15', 'nama_ortu' => 'Rusli', 'no_hp_ortu' => '081371100004', 'alamat' => 'Jl. Hang Tuah Sungai Apit'],
            ['nis' => '26005', 'nisn' => '0134500005', 'nama_siswa' => 'Nabila Azzahra', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2013-05-30', 'nama_ortu' => 'Khairul Anwar', 'no_hp_ortu' => '081371100005', 'alamat' => 'Kampung Tanjung Kuras, Kec. Sungai Apit'],
            ['nis' => '26006', 'nisn' => '0134500006', 'nama_siswa' => 'Reza Kurniawan', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2013-08-18', 'nama_ortu' => 'Burhanuddin', 'no_hp_ortu' => '081371100006', 'alamat' => 'Kampung Lelang, Kec. Sungai Apit'],
        ];

        $siswaRecords = [];

        foreach ($daftarSiswa7A as $itemSiswa) {
            $siswa = Siswa::updateOrCreate(
                ['nis' => $itemSiswa['nis']],
                array_merge($itemSiswa, [
                    'tempat_lahir' => 'Sungai Apit',
                    'hubungan_wali' => 'Orang Tua',
                    'status_siswa' => 'aktif',
                ])
            );

            AnggotaKelas::updateOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'tahun_ajaran' => '2026/2027',
                ],
                [
                    'kelas_id' => $kelas7A->id,
                    'aktif' => true,
                ]
            );

            $siswaRecords[$itemSiswa['nis']] = $siswa;
        }

        $daftarSiswa8A = [
            ['nis' => '25001', 'nisn' => '0124500001', 'nama_siswa' => 'Bagas Pratama', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '2012-03-11', 'nama_ortu' => 'Herman', 'no_hp_ortu' => '081371100007', 'alamat' => 'Kampung Lelang, Kec. Sungai Apit'],
            ['nis' => '25002', 'nisn' => '0124500002', 'nama_siswa' => 'Putri Wulandari', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '2012-09-24', 'nama_ortu' => 'Nasrul', 'no_hp_ortu' => '081371100008', 'alamat' => 'Sungai Apit, Kab. Siak'],
        ];

        foreach ($daftarSiswa8A as $itemSiswa) {
            $siswa = Siswa::updateOrCreate(
                ['nis' => $itemSiswa['nis']],
                array_merge($itemSiswa, [
                    'tempat_lahir' => 'Siak',
                    'hubungan_wali' => 'Orang Tua',
                    'status_siswa' => 'aktif',
                ])
            );

            AnggotaKelas::updateOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'tahun_ajaran' => '2026/2027',
                ],
                [
                    'kelas_id' => $kelas8A->id,
                    'aktif' => true,
                ]
            );
        }

        $tanggalPertemuan = ['2026-08-03', '2026-08-10', '2026-08-24'];

        foreach ($tanggalPertemuan as $idx => $tanggal) {
            $pertemuan = Pertemuan::updateOrCreate(
                [
                    'pengampu_id' => $pengampuMtk7A->id,
                    'pertemuan_ke' => $idx + 1,
                ],
                [
                    'tanggal' => $tanggal,
                    'jam_ke' => '1-2',
                    'materi' => 'Bilangan Bulat dan Pecahan Bagian '.($idx + 1),
                    'diinput_oleh' => $userMap['walikelas']->id,
                ]
            );

            Absensi::updateOrCreate(
                [
                    'pertemuan_id' => $pertemuan->id,
                    'siswa_id' => $siswaRecords['26003']->id,
                ],
                [
                    'status' => 'A',
                    'keterangan' => 'Tidak hadir tanpa keterangan',
                ]
            );
        }

        $pasalBolos = JenisPelanggaran::where('kode', 'P11')->first();
        $pasalRokok = JenisPelanggaran::where('kode', 'P20')->first();

        if ($pasalBolos !== null && $pasalRokok !== null) {
            $kasus1 = Kasus::updateOrCreate(
                ['kode_kasus' => 'KS-20260825-001'],
                [
                    'semester_id' => $semesterAktif->id,
                    'jenis_pelanggaran_id' => $pasalBolos->id,
                    'pengampu_id' => $pengampuMtk7A->id,
                    'tanggal_kejadian' => '2026-08-25',
                    'waktu_kejadian' => '09:30:00',
                    'lokasi_kejadian' => 'luar_kelas',
                    'detail_lokasi' => 'Belakang Kantin Sekolah',
                    'kronologi' => 'Siswa meninggalkan jam pelajaran setelah istirahat pertama tanpa izin guru.',
                    'hukuman_langsung_diberikan' => 'Pembinaan langsung oleh Wali Kelas dan pemberitahuan orang tua.',
                    'dilaporkan_oleh' => $userMap['walikelas']->id,
                    'ditangani_oleh' => $userMap['gurubk']->id,
                    'status' => 'diproses',
                ]
            );

            KasusSiswa::updateOrCreate(
                [
                    'kasus_id' => $kasus1->id,
                    'siswa_id' => $siswaRecords['26006']->id,
                ],
                [
                    'kelas_id' => $kelas7A->id,
                    'peran' => 'pelaku',
                    'poin_dikenakan' => $pasalBolos->bobot_poin,
                    'catatan' => 'Pelanggaran pertama semester ganjil.',
                ]
            );

            $kasus2 = Kasus::updateOrCreate(
                ['kode_kasus' => 'KS-20260902-002'],
                [
                    'semester_id' => $semesterAktif->id,
                    'jenis_pelanggaran_id' => $pasalRokok->id,
                    'pengampu_id' => null,
                    'tanggal_kejadian' => '2026-09-02',
                    'waktu_kejadian' => '13:15:00',
                    'lokasi_kejadian' => 'luar_sekolah',
                    'detail_lokasi' => 'Warung sekitar sekolah saat masih berseragam',
                    'kronologi' => 'Siswa kedapatan membawa rokok elektrik (vape) saat jam pulang sekolah masih mengenakan seragam.',
                    'hukuman_langsung_diberikan' => 'Barang bukti diamankan di ruang BK untuk diambil oleh orang tua.',
                    'dilaporkan_oleh' => $userMap['walikelas']->id,
                    'ditangani_oleh' => $userMap['gurubk']->id,
                    'status' => 'diproses',
                ]
            );

            KasusSiswa::updateOrCreate(
                [
                    'kasus_id' => $kasus2->id,
                    'siswa_id' => $siswaRecords['26006']->id,
                ],
                [
                    'kelas_id' => $kelas7A->id,
                    'peran' => 'pelaku',
                    'poin_dikenakan' => $pasalRokok->bobot_poin,
                    'catatan' => 'Total poin tahunan melewati ambang 30 poin (Peringatan Wali Kelas).',
                ]
            );
        }
    }
}
