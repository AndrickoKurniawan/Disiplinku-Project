<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndMultiRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_dapat_diakses_dan_rute_register_tertutup(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertNotFound();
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
        $this->assertSame('guru_mapel', session('active_role'));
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

    public function test_multi_role_switcher_mengubah_active_role_dan_membatasi_akses_middleware(): void
    {
        $user = User::factory()->create([
            'username' => 'multirole_uji',
            'password_hash' => 'password123',
            'role' => 'guru_mapel',
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);

        UserRole::create(['user_id' => $user->id, 'role' => 'guru_mapel']);
        UserRole::create(['user_id' => $user->id, 'role' => 'wali_kelas']);

        $this->actingAs($user)
            ->withSession(['active_role' => 'guru_mapel'])
            ->get(route('wali-kelas.dashboard'))
            ->assertForbidden();

        $switchResponse = $this->actingAs($user)
            ->withSession(['active_role' => 'guru_mapel'])
            ->post(route('role.switch'), ['role' => 'wali_kelas']);

        $switchResponse->assertRedirect(route('wali-kelas.dashboard'));
        $this->assertSame('wali_kelas', session('active_role'));

        $this->actingAs($user)
            ->withSession(['active_role' => 'wali_kelas'])
            ->get(route('wali-kelas.dashboard'))
            ->assertOk();

        $this->actingAs($user)
            ->withSession(['active_role' => 'wali_kelas'])
            ->post(route('role.switch'), ['role' => 'admin'])
            ->assertForbidden();

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $user->id,
            'aksi' => 'SWITCH_ROLE',
        ]);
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
            ->withSession(['active_role' => 'bk'])
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Nama Baru, S.Pd.',
                'email' => 'baru@smpn2sungaiapit.sch.id',
            ])
            ->assertRedirect(route('profil.edit'));

        $this->assertSame('Nama Baru, S.Pd.', $user->fresh()?->nama_lengkap);

        $this->actingAs($user)
            ->withSession(['active_role' => 'bk'])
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
