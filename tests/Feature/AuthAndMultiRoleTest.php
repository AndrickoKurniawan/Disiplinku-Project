<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengampu;
use App\Models\Semester;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthAndMultiRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_dan_aktivasi_siswa_dapat_diakses_oleh_tamu(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Username / NIS')
            ->assertSee('Aktivasi Akun Siswa');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Aktivasi Akun Siswa');
    }

    public function test_pengguna_aktif_dapat_login_menggunakan_password_hash_dan_tercatat_di_log(): void
    {
        $user = User::factory()->create([
            'username' => 'guru_uji',
            'password_hash' => 'password123',
            'role' => 'guru_mapel',
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);

        UserRole::create([
            'user_id' => $user->id,
            'role' => 'guru_mapel',
        ]);

        $response = $this->post('/login', [
            'username' => 'guru_uji',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('guru-mapel.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertFalse(session()->has('active_role'));
        $this->assertNotNull($user->fresh()?->terakhir_login);

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $user->id,
            'aksi' => 'LOGIN',
            'modul' => 'Autentikasi',
        ]);
    }

    public function test_akun_nonaktif_ditolak_saat_login_dan_tercatat_di_log(): void
    {
        $user = User::factory()->create([
            'username' => 'nonaktif_uji',
            'password_hash' => 'password123',
            'role' => 'guru_mapel',
            'aktif' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'username' => 'nonaktif_uji',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $user->id,
            'aksi' => 'LOGIN_DITOLAK_NONAKTIF',
            'modul' => 'Autentikasi',
        ]);
    }

    public function test_multi_role_simultan_memberi_akses_seluruh_peran_tanpa_switch_dan_menolak_peran_lain(): void
    {
        $guru = Guru::query()->create([
            'nama_lengkap' => 'Siti Aminah, S.Pd.',
            'aktif' => true,
        ]);

        $semester = Semester::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'nama_semester' => '2026/2027 Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-19',
            'aktif' => true,
        ]);

        $kelas = Kelas::query()->create([
            'tahun_ajaran' => '2026/2027',
            'tingkat' => 8,
            'nama_kelas' => 'VIII-A',
            'wali_kelas_id' => $guru->id,
            'aktif' => true,
        ]);

        $mapel = Mapel::query()->create([
            'kode_mapel' => 'IPA',
            'nama_mapel' => 'Ilmu Pengetahuan Alam',
            'aktif' => true,
        ]);

        Pengampu::query()->create([
            'semester_id' => $semester->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'jam_per_minggu' => 4,
            'aktif' => true,
        ]);

        $user = User::factory()->create([
            'guru_id' => $guru->id,
            'nama_lengkap' => $guru->nama_lengkap,
            'username' => 'multirole_uji',
            'password_hash' => 'password123',
            'role' => 'guru_mapel',
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);

        UserRole::create(['user_id' => $user->id, 'role' => 'guru_mapel']);
        UserRole::create(['user_id' => $user->id, 'role' => 'wali_kelas']);

        // Helper model User
        $this->assertEqualsCanonicalizing(['guru_mapel', 'wali_kelas'], $user->availableRoles());
        $this->assertTrue($user->hasRole('guru_mapel'));
        $this->assertTrue($user->hasRole('wali_kelas'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertTrue($user->hasAnyRole(['wali_kelas', 'bk']));
        $this->assertFalse($user->hasAnyRole(['admin', 'kepala_sekolah']));
        $this->assertSame('wali_kelas', $user->primaryRole());
        $this->assertSame(['Guru Mata Pelajaran', 'Wali Kelas'], $user->roleLabels());
        $this->assertSame('Guru Mata Pelajaran & Wali Kelas', $user->rolesSummaryLabel());

        // Fitur switch role telah dihapus
        $this->assertFalse(Route::has('role.switch'));
        $this->actingAs($user)->post('/switch-role', ['role' => 'wali_kelas'])->assertNotFound();

        // Rute kedua peran dapat diakses secara simultan tanpa perlu berpindah peran
        $dashboardResponse = $this->actingAs($user)->get(route('wali-kelas.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('Penugasan Mengajar Semester Aktif');
        $dashboardResponse->assertSee('Kelas Binaan Perwalian');
        $dashboardResponse->assertSee('Peran Akun');
        $dashboardResponse->assertDontSee('role-switcher-menu');
        $dashboardResponse->assertDontSee('Mode Peran Aktif');

        $this->actingAs($user)->get(route('guru-mapel.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('guru-mapel.absensi.index'))->assertOk();
        $this->actingAs($user)->get(route('wali-kelas.monitoring-poin.index'))->assertOk();

        // Proteksi 403 tetap ketat untuk peran yang tidak dimiliki
        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('kepala-sekolah.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('bk.dashboard'))->assertForbidden();
    }

    public function test_pengguna_dapat_memperbarui_profil_dan_password_hash(): void
    {
        $user = User::factory()->create([
            'username' => 'profil_uji',
            'nama_lengkap' => 'Nama Lama',
            'password_hash' => 'password123',
            'role' => 'bk',
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);

        UserRole::create(['user_id' => $user->id, 'role' => 'bk']);

        $this->actingAs($user)
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Nama Baru, S.Pd.',
                'email' => 'baru@smpn2sungaiapit.sch.id',
            ])
            ->assertRedirect(route('profil.edit'));

        $this->assertSame('Nama Baru, S.Pd.', $user->fresh()?->nama_lengkap);

        $this->actingAs($user)
            ->put(route('profil.password.update'), [
                'current_password' => 'password123',
                'password' => 'sandibaru2026',
                'password_confirmation' => 'sandibaru2026',
            ])
            ->assertRedirect(route('profil.edit'));

        $this->assertTrue(Hash::check('sandibaru2026', (string) $user->fresh()?->password_hash));

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $user->id,
            'aksi' => 'UBAH_PASSWORD',
        ]);
    }
}
