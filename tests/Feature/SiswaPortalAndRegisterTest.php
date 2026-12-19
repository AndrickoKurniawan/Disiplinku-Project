<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\JenisPelanggaran;
use App\Models\Kasus;
use App\Models\KasusSiswa;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Models\Mapel;
use App\Models\Pengampu;
use App\Models\PengaturanSekolah;
use App\Models\Pertemuan;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\SuratPanggilan;
use App\Models\SuratPeringatan;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SiswaPortalAndRegisterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{semester: Semester, kelas: Kelas, guru: Guru, mapel: Mapel, pengampu: Pengampu, siswaA: Siswa, siswaB: Siswa}
     */
    private function siapkanDataAkademik(): array
    {
        PengaturanSekolah::query()->create([
            'nama_sekolah' => 'SMP Negeri 2 Sungai Apit',
            'npsn' => '10403473',
            'jenjang' => 'SMP',
            'batas_hadir_min_persen' => 75,
            'poin_maksimal_tahunan' => 125,
        ]);

        $semester = Semester::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'nama_semester' => '2026/2027 Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'aktif' => true,
        ]);

        $guru = Guru::query()->create([
            'nama_lengkap' => 'Rizki Pratama, S.Pd.',
            'aktif' => true,
        ]);

        $kelas = Kelas::query()->create([
            'tahun_ajaran' => '2026/2027',
            'tingkat' => 7,
            'nama_kelas' => 'VII-A',
            'wali_kelas_id' => $guru->id,
            'aktif' => true,
        ]);

        $mapel = Mapel::query()->create([
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika',
            'aktif' => true,
        ]);

        $pengampu = Pengampu::query()->create([
            'semester_id' => $semester->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'jam_per_minggu' => 5,
            'aktif' => true,
        ]);

        $siswaA = Siswa::query()->create([
            'nis' => '26001',
            'nisn' => '0134500001',
            'nama_siswa' => 'Ahmad Fauzan Pratama',
            'jenis_kelamin' => 'L',
            'status_siswa' => 'aktif',
        ]);

        $siswaB = Siswa::query()->create([
            'nis' => '26002',
            'nisn' => '0134500002',
            'nama_siswa' => 'Bunga Citra Rahasia',
            'jenis_kelamin' => 'P',
            'status_siswa' => 'aktif',
        ]);

        AnggotaKelas::query()->create([
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswaA->id,
            'tahun_ajaran' => '2026/2027',
            'aktif' => true,
        ]);

        AnggotaKelas::query()->create([
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswaB->id,
            'tahun_ajaran' => '2026/2027',
            'aktif' => true,
        ]);

        return compact('semester', 'kelas', 'guru', 'mapel', 'pengampu', 'siswaA', 'siswaB');
    }

    public function test_step1_gagal_dan_sukses_serta_akses_langsung_step2_atau_expired_ditolak(): void
    {
        $data = $this->siapkanDataAkademik();
        $siswaAktif = $data['siswaA'];

        $siswaPindah = Siswa::query()->create([
            'nis' => '26099',
            'nisn' => '0134500099',
            'nama_siswa' => 'Siswa Pindah',
            'jenis_kelamin' => 'L',
            'status_siswa' => 'pindah',
        ]);

        // Akses langsung Step 2 tanpa session -> redirect register
        $this->get(route('register.password'))->assertRedirect(route('register'));
        $this->post(route('register.complete'), [
            'password' => 'sandisiswa123',
            'password_confirmation' => 'sandisiswa123',
        ])->assertRedirect(route('register'));

        // Session expired pada Step 2 -> forget session & redirect register
        $this->withSession([
            'aktivasi_siswa' => [
                'siswa_id' => $siswaAktif->id,
                'expires_at' => now()->subMinute()->timestamp,
            ],
        ])->get(route('register.password'))
            ->assertRedirect(route('register'));
        $this->assertFalse(session()->has('aktivasi_siswa'));

        // Step 1 gagal: NIS tidak ada, NISN salah, siswa tidak aktif -> semua memberi error generik seragam
        $gagalNis = $this->from(route('register'))->post(route('register.verify'), [
            'nis' => '99999',
            'nisn' => '0134500001',
        ]);
        $gagalNis->assertRedirect(route('register'))->assertSessionHasErrors('nis');
        $pesan1 = session('errors')->first('nis');

        $gagalNisn = $this->from(route('register'))->post(route('register.verify'), [
            'nis' => $siswaAktif->nis,
            'nisn' => '0000000000',
        ]);
        $gagalNisn->assertRedirect(route('register'))->assertSessionHasErrors('nis');
        $pesan2 = session('errors')->first('nis');

        $gagalStatus = $this->from(route('register'))->post(route('register.verify'), [
            'nis' => $siswaPindah->nis,
            'nisn' => (string) $siswaPindah->nisn,
        ]);
        $gagalStatus->assertRedirect(route('register'))->assertSessionHasErrors('nis');
        $pesan3 = session('errors')->first('nis');

        $this->assertSame($pesan1, $pesan2);
        $this->assertSame($pesan1, $pesan3);

        // Step 1 sukses (dengan trim spasi) & Step 2 tampil nama lengkap utuh + kelas + tombol batal
        $this->post(route('register.verify'), [
            'nis' => '  26001  ',
            'nisn' => '  0134500001 ',
        ])->assertRedirect(route('register.password'));

        $this->get(route('register.password'))
            ->assertOk()
            ->assertSee('Ahmad Fauzan Pratama')
            ->assertSee('26001')
            ->assertSee('VII-A')
            ->assertSee('Bukan data saya / Ganti NIS');

        // Tombol batal membersihkan session & kembali ke Step 1
        $this->post(route('register.cancel'))->assertRedirect(route('register'));
        $this->assertFalse(session()->has('aktivasi_siswa'));
    }

    public function test_aktivasi_email_kosong_dan_isi_duplikat_ditolak_serta_login_ulang_pakai_nis(): void
    {
        config([
            'session.driver' => 'file',
            'cache.default' => 'file',
        ]);
        Cache::store('file')->clear();

        $data = $this->siapkanDataAkademik();
        $siswaA = $data['siswaA'];
        $siswaB = $data['siswaB'];

        // 1. Aktivasi dengan email KOSONG (nullable)
        $this->post(route('register.verify'), [
            'nis' => $siswaA->nis,
            'nisn' => (string) $siswaA->nisn,
        ])->assertRedirect(route('register.password'));

        $this->post(route('register.complete'), [
            'email' => '',
            'password' => 'sandisiswa2026',
            'password_confirmation' => 'sandisiswa2026',
        ])->assertRedirect(route('siswa.dashboard'));

        $userA = User::query()->where('siswa_id', $siswaA->id)->firstOrFail();
        $this->assertNull($userA->email);
        $this->assertSame($siswaA->nis, $userA->username);
        $this->assertSame('siswa', $userA->role);
        $this->assertFalse($userA->wajib_ganti_password);
        $this->assertNotNull($userA->password_diubah_pada);
        $this->assertTrue(Hash::check('sandisiswa2026', $userA->password_hash));

        $logA = LogAktivitas::query()->where('aksi', 'AKTIVASI_AKUN_SISWA')->where('user_id', $userA->id)->firstOrFail();
        $this->assertStringNotContainsString('sandisiswa2026', json_encode($logA->toArray()) ?: '');

        // Logout lalu cek aktivasi duplikat pada Step 1 ditolak
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->from(route('register'))->post(route('register.verify'), [
            'nis' => $siswaA->nis,
            'nisn' => (string) $siswaA->nisn,
        ])->assertRedirect(route('register'))->assertSessionHasErrors('nis');

        // Login ulang pakai NIS -> diarahkan ke siswa.dashboard
        $this->post(route('login.attempt'), [
            'username' => $siswaA->nis,
            'password' => 'sandisiswa2026',
        ])->assertRedirect(route('siswa.dashboard'));
        $this->assertAuthenticatedAs($userA);

        $this->post(route('logout'));

        // 2. Aktivasi Siswa B dengan email TERISI
        $this->post(route('register.verify'), [
            'nis' => $siswaB->nis,
            'nisn' => (string) $siswaB->nisn,
        ])->assertRedirect(route('register.password'));

        $this->post(route('register.complete'), [
            'email' => 'bunga.citra@siswa.sch.id',
            'password' => 'sandibunga2026',
            'password_confirmation' => 'sandibunga2026',
        ])->assertRedirect(route('siswa.dashboard'));

        $userB = User::query()->where('siswa_id', $siswaB->id)->firstOrFail();
        $this->assertSame('bunga.citra@siswa.sch.id', $userB->email);

        $this->post(route('logout'));

        // 3. Race-condition duplikat pada Step 2 (akun terlanjur ada saat session masih aktif) ditolak aman
        $siswaC = Siswa::query()->create([
            'nis' => '26003',
            'nisn' => '0134500003',
            'nama_siswa' => 'Dimas Saputra',
            'jenis_kelamin' => 'L',
            'status_siswa' => 'aktif',
        ]);

        $this->withSession([
            'aktivasi_siswa' => [
                'siswa_id' => $siswaC->id,
                'expires_at' => now()->addMinutes(5)->timestamp,
            ],
        ]);

        User::factory()->create([
            'siswa_id' => $siswaC->id,
            'username' => $siswaC->nis,
            'nama_lengkap' => $siswaC->nama_siswa,
            'role' => 'siswa',
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.2'])
            ->post(route('register.complete'), [
                'email' => 'dimas@siswa.sch.id',
                'password' => 'sandibaru123',
                'password_confirmation' => 'sandibaru123',
            ])->assertRedirect(route('register'))->assertSessionHasErrors('nis');
    }

    public function test_portal_siswa_200_anti_idor_tanpa_catatan_internal_dan_403_seluruh_rute_staf(): void
    {
        $data = $this->siapkanDataAkademik();
        $siswaA = $data['siswaA'];
        $siswaB = $data['siswaB'];

        $guruBk = User::factory()->create([
            'guru_id' => $data['guru']->id,
            'role' => 'bk',
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);

        $userSiswaA = User::factory()->create([
            'siswa_id' => $siswaA->id,
            'username' => $siswaA->nis,
            'nama_lengkap' => $siswaA->nama_siswa,
            'role' => 'siswa',
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);
        UserRole::query()->create(['user_id' => $userSiswaA->id, 'role' => 'siswa']);

        // Pertemuan & absensi
        Pertemuan::query()->create([
            'pengampu_id' => $data['pengampu']->id,
            'pertemuan_ke' => 1,
            'tanggal' => '2026-08-03',
            'materi' => 'Aljabar Dasar',
            'diinput_oleh' => $guruBk->id,
        ]);
        $pt2 = Pertemuan::query()->create([
            'pengampu_id' => $data['pengampu']->id,
            'pertemuan_ke' => 2,
            'tanggal' => '2026-08-10',
            'materi' => 'Persamaan Linear',
            'diinput_oleh' => $guruBk->id,
        ]);
        Absensi::query()->create([
            'pertemuan_id' => $pt2->id,
            'siswa_id' => $siswaA->id,
            'status' => 'A',
        ]);

        // Kasus kolektif melibatkan Siswa A dan Siswa B
        $pasal = JenisPelanggaran::query()->create([
            'kode' => 'T-01',
            'nama_jenis' => 'Atribut Seragam Tidak Lengkap',
            'kriteria' => 'ringan',
            'bobot_poin' => 5,
            'aktif' => true,
        ]);
        $kasus = Kasus::query()->create([
            'kode_kasus' => 'KS-2026-0101',
            'semester_id' => $data['semester']->id,
            'jenis_pelanggaran_id' => $pasal->id,
            'tanggal_kejadian' => '2026-08-11',
            'lokasi_kejadian' => 'luar_kelas',
            'kronologi' => 'Pemeriksaan kerapian apel pagi.',
            'dilaporkan_oleh' => $guruBk->id,
            'status' => 'diproses',
        ]);
        KasusSiswa::query()->create([
            'kasus_id' => $kasus->id,
            'siswa_id' => $siswaA->id,
            'kelas_id' => $data['kelas']->id,
            'peran' => 'pelaku',
            'poin_dikenakan' => 5,
            'catatan' => 'Catatan pembinaan Ahmad',
        ]);
        KasusSiswa::query()->create([
            'kasus_id' => $kasus->id,
            'siswa_id' => $siswaB->id,
            'kelas_id' => $data['kelas']->id,
            'peran' => 'pelaku',
            'poin_dikenakan' => 20,
            'catatan' => 'CATATAN_SISWA_LAIN_RAHASIA',
        ]);

        // Surat SP & Surat Panggilan dengan catatan_internal rahasia
        SuratPeringatan::query()->create([
            'nomor_surat' => '421.3/SP-010/SMPN2SA/2026',
            'jalur' => 'alfa',
            'siswa_id' => $siswaA->id,
            'kelas_id' => $data['kelas']->id,
            'semester_id' => $data['semester']->id,
            'tahun_ajaran' => '2026/2027',
            'mapel_id' => $data['mapel']->id,
            'tingkat_sp' => 1,
            'jumlah_alfa_saat_terbit' => 3,
            'tanggal_terbit' => '2026-08-15',
            'alasan_ringkas' => 'Alasan resmi SP untuk Ahmad',
            'catatan_internal' => 'CATATAN_INTERNAL_SP_RAHASIA',
            'status' => 'diterbitkan',
            'dibuat_oleh' => $guruBk->id,
        ]);
        SuratPeringatan::query()->create([
            'nomor_surat' => '421.3/SP-099/SMPN2SA/2026',
            'jalur' => 'poin',
            'siswa_id' => $siswaB->id,
            'kelas_id' => $data['kelas']->id,
            'semester_id' => $data['semester']->id,
            'tahun_ajaran' => '2026/2027',
            'tingkat_sp' => 2,
            'total_poin_saat_terbit' => 75,
            'tanggal_terbit' => '2026-08-15',
            'alasan_ringkas' => 'SP_MILIK_BUNGA_RAHASIA',
            'status' => 'diterbitkan',
            'dibuat_oleh' => $guruBk->id,
        ]);
        SuratPanggilan::query()->create([
            'nomor_surat' => '421.3/SPO-010/SMPN2SA/2026',
            'siswa_id' => $siswaA->id,
            'kelas_id' => $data['kelas']->id,
            'semester_id' => $data['semester']->id,
            'tanggal_surat' => '2026-08-16',
            'tanggal_pertemuan' => '2026-08-20',
            'jam_pertemuan' => '09:00 WIB',
            'tempat_pertemuan' => 'Ruang BK',
            'keperluan_umum' => 'Pembinaan kehadiran siswa',
            'menghadap_kepada' => 'Guru BK',
            'catatan_internal' => 'CATATAN_INTERNAL_PANGGILAN_RAHASIA',
            'status' => 'diterbitkan',
            'dibuat_oleh' => $guruBk->id,
        ]);

        // Keempat halaman portal siswa mengembalikan 200 OK, anti-IDOR, tanpa catatan_internal & tanpa nama siswa lain
        $this->actingAs($userSiswaA)
            ->get(route('siswa.dashboard', ['siswa_id' => $siswaB->id]))
            ->assertOk()
            ->assertSee('Ahmad Fauzan Pratama')
            ->assertSee('50.0%')
            ->assertSee('120 poin')
            ->assertSee('Profil & Ubah Sandi', false)
            ->assertDontSee('Bunga Citra Rahasia')
            ->assertDontSee('CATATAN_INTERNAL_SP_RAHASIA')
            ->assertDontSee('CATATAN_INTERNAL_PANGGILAN_RAHASIA')
            ->assertDontSee('Data Master Akademik');

        $this->actingAs($userSiswaA)
            ->get(route('siswa.absensi', ['siswa_id' => $siswaB->id]))
            ->assertOk()
            ->assertSee('Matematika')
            ->assertSee('Aljabar Dasar')
            ->assertDontSee('Bunga Citra Rahasia');

        $this->actingAs($userSiswaA)
            ->get(route('siswa.pelanggaran', ['siswa_id' => $siswaB->id]))
            ->assertOk()
            ->assertSee('Atribut Seragam Tidak Lengkap')
            ->assertSee('+5 Poin')
            ->assertDontSee('Bunga Citra Rahasia')
            ->assertDontSee('CATATAN_SISWA_LAIN_RAHASIA');

        $this->actingAs($userSiswaA)
            ->get(route('siswa.surat', ['tab' => 'sp', 'siswa_id' => $siswaB->id]))
            ->assertOk()
            ->assertSee('421.3/SP-010/SMPN2SA/2026')
            ->assertDontSee('CATATAN_INTERNAL_SP_RAHASIA')
            ->assertDontSee('421.3/SP-099/SMPN2SA/2026')
            ->assertDontSee('SP_MILIK_BUNGA_RAHASIA')
            ->assertDontSee('Bunga Citra Rahasia');

        $this->actingAs($userSiswaA)
            ->get(route('siswa.surat', ['tab' => 'panggilan', 'siswa_id' => $siswaB->id]))
            ->assertOk()
            ->assertSee('421.3/SPO-010/SMPN2SA/2026')
            ->assertDontSee('CATATAN_INTERNAL_PANGGILAN_RAHASIA')
            ->assertDontSee('Bunga Citra Rahasia');

        // 403 seluruh rute staf oleh akun siswa
        foreach ([
            'admin.dashboard',
            'admin.users.index',
            'guru-mapel.dashboard',
            'guru-mapel.absensi.index',
            'wali-kelas.dashboard',
            'wali-kelas.monitoring.index',
            'bk.dashboard',
            'bk.kasus.index',
            'kepala-sekolah.dashboard',
        ] as $ruteStaf) {
            $this->actingAs($userSiswaA)->get(route($ruteStaf))->assertForbidden();
        }
    }

    public function test_tab_admin_staf_vs_siswa_aksi_kelola_dan_lima_peran_lama_nol_regresi(): void
    {
        $data = $this->siapkanDataAkademik();

        $admin = User::factory()->create(['username' => 'admin_uji', 'role' => 'admin', 'aktif' => true, 'wajib_ganti_password' => false]);
        $guruMapel = User::factory()->create(['guru_id' => $data['guru']->id, 'username' => 'gm_uji', 'role' => 'guru_mapel', 'aktif' => true, 'wajib_ganti_password' => false]);
        $waliKelas = User::factory()->create(['username' => 'wk_uji', 'role' => 'wali_kelas', 'aktif' => true, 'wajib_ganti_password' => false]);
        $bk = User::factory()->create(['username' => 'bk_uji', 'role' => 'bk', 'aktif' => true, 'wajib_ganti_password' => false]);
        $kepsek = User::factory()->create(['username' => 'ks_uji', 'role' => 'kepala_sekolah', 'aktif' => true, 'wajib_ganti_password' => false]);

        $akunSiswa = User::factory()->create([
            'siswa_id' => $data['siswaA']->id,
            'username' => $data['siswaA']->nis,
            'nama_lengkap' => $data['siswaA']->nama_siswa,
            'role' => 'siswa',
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);
        UserRole::query()->create(['user_id' => $akunSiswa->id, 'role' => 'siswa']);

        // 1. 0 regresi pada 5 peran lama (dashboard masing-masing 200 OK & terblokir 403 dari portal siswa)
        $pemetaanPeranLama = [
            [$admin, 'admin.dashboard'],
            [$guruMapel, 'guru-mapel.dashboard'],
            [$waliKelas, 'wali-kelas.dashboard'],
            [$bk, 'bk.dashboard'],
            [$kepsek, 'kepala-sekolah.dashboard'],
        ];

        foreach ($pemetaanPeranLama as [$penggunaStaf, $ruteDashboard]) {
            $this->actingAs($penggunaStaf)->get(route($ruteDashboard))->assertOk();
            $this->actingAs($penggunaStaf)->get(route('siswa.dashboard'))->assertForbidden();
        }

        // 2. Tab Akun Staf vs Tab Akun Siswa (termasuk ringkasan sudah/belum aktivasi)
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Akun Staf')
            ->assertSee('Akun Siswa')
            ->assertSee('gm_uji')
            ->assertDontSee('Ahmad Fauzan Pratama');

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertDontSee('value="siswa"', false);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['tab' => 'siswa']))
            ->assertOk()
            ->assertSee('Sudah Aktivasi')
            ->assertSee('Belum Aktivasi')
            ->assertSee('Ahmad Fauzan Pratama')
            ->assertDontSee('gm_uji');

        // 3. Tolak pembuatan role 'siswa' di form staf & tolak edit role akun siswa menjadi staf
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'nama_lengkap' => 'Siswa Ilegal',
            'username' => 'siswa_ilegal',
            'role' => 'siswa',
            'aktif' => 1,
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->put(route('admin.users.update', $akunSiswa), [
            'nama_lengkap' => 'Ubah Ke Staf',
            'username' => $akunSiswa->username,
            'role' => 'guru_mapel',
            'aktif' => 1,
        ])->assertSessionHasErrors('role');
        $this->assertSame('siswa', $akunSiswa->fresh()?->role);

        // 4. Reset sandi akun siswa -> wajib_ganti_password = true + tercatat di log_aktivitas
        $this->actingAs($admin)
            ->patch(route('admin.users.reset-password', $akunSiswa))
            ->assertRedirect(route('admin.users.index', ['tab' => 'siswa']))
            ->assertSessionHas('kredensial_baru');

        $this->assertTrue((bool) $akunSiswa->fresh()?->wajib_ganti_password);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'RESET_PASSWORD',
            'modul' => 'Akun Pengguna',
            'referensi_id' => $akunSiswa->id,
        ]);

        // 5. Toggle aktif (nonaktifkan) akun siswa -> tercatat di log_aktivitas & ditolak masuk
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-aktif', $akunSiswa))
            ->assertRedirect(route('admin.users.index', ['tab' => 'siswa']));

        $this->assertFalse((bool) $akunSiswa->fresh()?->aktif);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'TOGGLE_AKTIF',
            'modul' => 'Akun Pengguna',
            'referensi_id' => $akunSiswa->id,
        ]);

        // 6. Hapus akun user siswa tanpa menghapus data master siswa + tercatat di log_aktivitas
        $idAkunSiswa = $akunSiswa->id;
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $akunSiswa))
            ->assertRedirect(route('admin.users.index', ['tab' => 'siswa']));

        $this->assertDatabaseMissing('users', ['id' => $idAkunSiswa]);
        $this->assertDatabaseHas('siswa', ['id' => $data['siswaA']->id, 'nis' => '26001']);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'HAPUS',
            'modul' => 'Akun Pengguna',
            'referensi_id' => $idAkunSiswa,
        ]);
    }
}
