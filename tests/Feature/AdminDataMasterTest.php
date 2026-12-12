<?php

namespace Tests\Feature;

use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\JenisPelanggaran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PengaturanSekolah;
use App\Models\Pengampu;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdminDataMasterTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);
    }

    private function sebagaiAdmin(): static
    {
        return $this->actingAs($this->admin())->withSession(['active_role' => 'admin']);
    }

    private function buatSemester(string $ta = '2026/2027', string $smt = 'ganjil', bool $aktif = false): Semester
    {
        return Semester::query()->create([
            'tahun_ajaran' => $ta,
            'semester' => $smt,
            'nama_semester' => "{$ta} ".ucfirst($smt),
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'aktif' => $aktif,
        ]);
    }

    /**
     * @param  array<int, array<int, string|null>>  $baris
     */
    private function buatBerkasExcel(array $judul, array $baris): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $lembar = $spreadsheet->getActiveSheet();
        $lembar->fromArray($judul, null, 'A1', true);
        $lembar->fromArray($baris, null, 'A2', true);

        $jalur = tempnam(sys_get_temp_dir(), 'xls').'.xlsx';
        (new Xlsx($spreadsheet))->save($jalur);

        return new UploadedFile($jalur, 'data.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_peran_non_admin_ditolak_mengakses_data_master(): void
    {
        $guru = User::factory()->create(['role' => 'guru_mapel', 'aktif' => true, 'wajib_ganti_password' => false]);

        $this->actingAs($guru)->withSession(['active_role' => 'guru_mapel'])
            ->get(route('admin.semester.index'))
            ->assertForbidden();
    }

    public function test_semester_hanya_satu_yang_aktif_dan_tercatat_di_log(): void
    {
        $lama = $this->buatSemester('2026/2027', 'ganjil', true);
        $baru = $this->buatSemester('2026/2027', 'genap');

        $this->sebagaiAdmin()
            ->patch(route('admin.semester.aktifkan', $baru))
            ->assertRedirect(route('admin.semester.index'));

        $this->assertFalse($lama->fresh()->aktif);
        $this->assertTrue($baru->fresh()->aktif);
        $this->assertSame(1, Semester::query()->where('aktif', true)->count());
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'AKTIFKAN_SEMESTER', 'modul' => 'Master Semester']);
    }

    public function test_semester_ganda_pada_tahun_ajaran_yang_sama_ditolak(): void
    {
        $this->buatSemester();

        $this->sebagaiAdmin()->post(route('admin.semester.store'), [
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
        ])->assertSessionHasErrors('semester');
    }

    public function test_admin_membuat_akun_multi_role_dan_reset_password(): void
    {
        $guru = Guru::query()->create(['nama_lengkap' => 'Budi Santoso, S.Pd.', 'aktif' => true]);

        $this->sebagaiAdmin()->post(route('admin.users.store'), [
            'guru_id' => $guru->id,
            'nama_lengkap' => $guru->nama_lengkap,
            'username' => 'budi.s',
            'role' => 'guru_mapel',
            'roles_tambahan' => ['wali_kelas', 'bk'],
            'aktif' => 1,
        ])->assertRedirect(route('admin.users.index'))->assertSessionHas('kredensial_baru');

        $user = User::query()->where('username', 'budi.s')->firstOrFail();
        $this->assertTrue($user->wajib_ganti_password);
        $this->assertEqualsCanonicalizing(['guru_mapel', 'wali_kelas', 'bk'], $user->availableRoles());

        $user->update(['wajib_ganti_password' => false]);

        $this->sebagaiAdmin()->patch(route('admin.users.reset-password', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('kredensial_baru');

        $this->assertTrue($user->fresh()->wajib_ganti_password);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'RESET_PASSWORD']);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'TAMBAH', 'modul' => 'Akun Pengguna']);
    }

    public function test_toggle_jenis_pelanggaran_dan_pembaruan_pengaturan_sekolah(): void
    {
        $pasal = JenisPelanggaran::query()->create([
            'kode' => 'P01', 'nama_jenis' => 'Alpa', 'kriteria' => 'sedang', 'bobot_poin' => 7, 'aktif' => true,
        ]);

        $this->sebagaiAdmin()->patch(route('admin.jenis-pelanggaran.toggle', $pasal))->assertRedirect();
        $this->assertFalse($pasal->fresh()->aktif);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'TOGGLE_AKTIF']);

        $this->sebagaiAdmin()->put(route('admin.pengaturan.update'), [
            'nama_sekolah' => 'SMP Negeri 2 Sungai Apit', 'npsn' => '10403473', 'jenjang' => 'SMP',
            'alamat_sekolah' => 'Jl. Nurdin', 'kelurahan_kampung' => 'Kampung Lelang', 'kecamatan' => 'Sungai Apit',
            'kabupaten_kota' => 'Kabupaten Siak', 'provinsi' => 'Riau', 'nama_instansi_induk' => 'PEMERINTAH KABUPATEN SIAK',
            'nama_dinas' => 'DINAS PENDIDIKAN', 'kota_surat' => 'Sungai Apit', 'kode_surat' => 'SMPN2SA',
            'kode_klasifikasi_surat' => '421.3', 'batas_hadir_min_persen' => 80, 'poin_maksimal_tahunan' => 125,
        ])->assertRedirect(route('admin.pengaturan.index'));

        $this->assertSame(80, PengaturanSekolah::query()->firstOrFail()->batas_hadir_min_persen);
    }

    public function test_pengampu_duplikat_ditolak_dan_tahun_ajaran_harus_cocok(): void
    {
        $semester = $this->buatSemester(aktif: true);
        $kelas = Kelas::query()->create(['tahun_ajaran' => '2026/2027', 'tingkat' => 7, 'nama_kelas' => '7A', 'aktif' => true]);
        $kelasLain = Kelas::query()->create(['tahun_ajaran' => '2025/2026', 'tingkat' => 8, 'nama_kelas' => '8A', 'aktif' => true]);
        $mapel = Mapel::query()->create(['kode_mapel' => 'MTK', 'nama_mapel' => 'Matematika', 'aktif' => true]);
        $guruA = Guru::query()->create(['nama_lengkap' => 'Guru A', 'aktif' => true]);
        $guruB = Guru::query()->create(['nama_lengkap' => 'Guru B', 'aktif' => true]);

        $payload = ['semester_id' => $semester->id, 'kelas_id' => $kelas->id, 'mapel_id' => $mapel->id, 'guru_id' => $guruA->id, 'aktif' => 1];

        $this->sebagaiAdmin()->post(route('admin.pengampu.store'), $payload)->assertSessionHasNoErrors();
        $this->assertSame(1, Pengampu::query()->count());

        $this->sebagaiAdmin()->post(route('admin.pengampu.store'), [...$payload, 'guru_id' => $guruB->id])
            ->assertSessionHasErrors('mapel_id');

        $this->sebagaiAdmin()->post(route('admin.pengampu.store'), [...$payload, 'kelas_id' => $kelasLain->id])
            ->assertSessionHasErrors('kelas_id');

        $this->assertSame(1, Pengampu::query()->count());
    }

    public function test_impor_siswa_melaporkan_baris_gagal_dan_menempatkan_ke_kelas(): void
    {
        Siswa::query()->create(['nis' => '1002', 'nisn' => '9000000002', 'nama_siswa' => 'Sudah Ada', 'jenis_kelamin' => 'L']);
        $kelas = Kelas::query()->create(['tahun_ajaran' => '2026/2027', 'tingkat' => 7, 'nama_kelas' => '7A', 'aktif' => true]);

        $berkas = $this->buatBerkasExcel(
            ['NIS', 'NISN', 'Nama Siswa', 'L/P', 'Tempat Lahir', 'Tanggal Lahir', 'Nama Orang Tua', 'No HP Orang Tua', 'Alamat'],
            [
                ['1001', '9000000001', 'Ani Lestari', 'P', 'Siak', '17/08/2012', 'Rahmat', '08123456789', 'Jl. Merdeka'],
                ['1002', null, 'NIS Bentrok DB', 'L', null, null, null, null, null],
                ['1003', '9000000001', 'NISN Bentrok Berkas', 'L', null, null, null, null, null],
                ['1001', null, 'NIS Ganda Berkas', 'P', null, null, null, null, null],
                ['1004', null, 'Jenis Kelamin Salah', 'X', null, null, null, null, null],
                ['1005', null, 'Tanggal Salah', 'L', null, '31/02/2012', null, null, null],
                ['1006', '9000000006', 'Doni Pratama', 'Laki-laki', null, '2011-05-04', null, null, null],
            ],
        );

        $this->sebagaiAdmin()->post(route('admin.siswa.import.store'), ['berkas' => $berkas, 'kelas_id' => $kelas->id])
            ->assertRedirect(route('admin.siswa.import'))
            ->assertSessionHas('laporan_import', function (array $laporan): bool {
                return $laporan['total'] === 7 && $laporan['berhasil'] === 2 && $laporan['gagal'] === 5
                    && str_contains($laporan['baris_gagal'][0]['alasan'], 'NIS sudah terdaftar')
                    && str_contains($laporan['baris_gagal'][1]['alasan'], 'NISN ganda');
            });

        $this->assertDatabaseHas('siswa', ['nis' => '1001', 'nama_siswa' => 'Ani Lestari', 'tanggal_lahir' => '2012-08-17']);
        $this->assertDatabaseHas('siswa', ['nis' => '1006', 'jenis_kelamin' => 'L']);
        $this->assertDatabaseMissing('siswa', ['nis' => '1004']);
        $this->assertSame(2, AnggotaKelas::query()->where('kelas_id', $kelas->id)->count());
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'IMPOR_SISWA']);
    }

    public function test_impor_anggota_kelas_menolak_siswa_yang_sudah_berkelas(): void
    {
        $kelasA = Kelas::query()->create(['tahun_ajaran' => '2026/2027', 'tingkat' => 7, 'nama_kelas' => '7A', 'aktif' => true]);
        Kelas::query()->create(['tahun_ajaran' => '2026/2027', 'tingkat' => 7, 'nama_kelas' => '7B', 'aktif' => true]);
        $s1 = Siswa::query()->create(['nis' => '2001', 'nama_siswa' => 'Satu', 'jenis_kelamin' => 'L']);
        Siswa::query()->create(['nis' => '2002', 'nama_siswa' => 'Dua', 'jenis_kelamin' => 'P']);
        AnggotaKelas::query()->create(['kelas_id' => $kelasA->id, 'siswa_id' => $s1->id, 'tahun_ajaran' => '2026/2027', 'aktif' => true]);

        $berkas = $this->buatBerkasExcel(
            ['NIS', 'NISN', 'Nama Siswa', 'Nama Kelas'],
            [
                ['2001', null, 'Satu', '7B'],
                ['2002', null, 'Dua', '7B'],
                ['9999', null, 'Tidak Ada', '7B'],
                ['2002', null, 'Dua lagi', '7A'],
            ],
        );

        $this->sebagaiAdmin()->post(route('admin.anggota-kelas.import.store'), ['berkas' => $berkas, 'tahun_ajaran' => '2026/2027'])
            ->assertSessionHas('laporan_import', fn (array $l): bool => $l['berhasil'] === 1 && $l['gagal'] === 3);

        $this->assertDatabaseHas('anggota_kelas', ['siswa_id' => $s1->id, 'kelas_id' => $kelasA->id]);
        $this->assertSame(2, AnggotaKelas::query()->count());
    }

    public function test_template_excel_dapat_diunduh(): void
    {
        $respons = $this->sebagaiAdmin()->get(route('admin.siswa.template'));
        $respons->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $respons->headers->get('content-type'));

        $this->sebagaiAdmin()->get(route('admin.anggota-kelas.template'))->assertOk();
    }

    public function test_seluruh_halaman_master_dapat_dirender(): void
    {
        $this->buatSemester(aktif: true);
        $rute = [
            'admin.semester.index', 'admin.semester.create', 'admin.guru.index', 'admin.guru.create',
            'admin.users.index', 'admin.users.create', 'admin.kelas.index', 'admin.kelas.create',
            'admin.anggota-kelas.index', 'admin.anggota-kelas.import', 'admin.siswa.index', 'admin.siswa.create',
            'admin.siswa.import', 'admin.mapel.index', 'admin.mapel.create', 'admin.pengampu.index',
            'admin.pengampu.create', 'admin.jenis-pelanggaran.index', 'admin.jenis-pelanggaran.create',
            'admin.aturan-sanksi.index', 'admin.aturan-sanksi.sp.create', 'admin.aturan-sanksi.poin.create',
            'admin.pengaturan.index',
        ];

        $admin = $this->admin();

        foreach ($rute as $nama) {
            $this->actingAs($admin)->withSession(['active_role' => 'admin'])->get(route($nama))->assertOk();
        }
    }
}
