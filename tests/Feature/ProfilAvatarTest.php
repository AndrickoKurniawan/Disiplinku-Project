<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProfilAvatarTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<int, string>
     */
    private array $createdAvatarFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdAvatarFiles as $filename) {
            $path = public_path('uploads/avatars/'.basename($filename));
            if (File::isFile($path)) {
                File::delete($path);
            }
        }

        parent::tearDown();
    }

    public function test_user_tanpa_avatar_mendapatkan_fallback_svg_inisial_pada_avatar_url(): void
    {
        $user = User::factory()->create([
            'nama_lengkap' => 'Budi Santoso, S.Pd.',
            'avatar' => null,
            'wajib_ganti_password' => false,
        ]);

        $this->assertFalse($user->hasAvatar());
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $user->avatar_url);

        $svgDecoded = (string) base64_decode(substr($user->avatar_url, strlen('data:image/svg+xml;base64,')));
        $this->assertStringContainsString('BS', $svgDecoded);
    }

    public function test_semua_role_dapat_mengunggah_mengganti_dan_menghapus_foto_profil_beserta_file_lama(): void
    {
        $siswa = Siswa::query()->create([
            'nis' => '10099',
            'nisn' => '0012345678',
            'nama_siswa' => 'Rina Permata',
            'jenis_kelamin' => 'P',
            'status_siswa' => 'aktif',
        ]);

        $user = User::factory()->create([
            'siswa_id' => $siswa->id,
            'nama_lengkap' => $siswa->nama_siswa,
            'username' => $siswa->nis,
            'role' => 'siswa',
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);
        UserRole::query()->create(['user_id' => $user->id, 'role' => 'siswa']);

        // 1. Upload foto pertama
        $fotoPertama = UploadedFile::fake()->image('foto_pertama.jpg', 400, 400);

        $this->actingAs($user)
            ->post(route('profil.avatar.update'), [
                'avatar' => $fotoPertama,
            ])
            ->assertRedirect(route('profil.edit'))
            ->assertSessionHas('success');

        $user->refresh();
        $namaFilePertama = (string) $user->avatar;
        $this->createdAvatarFiles[] = $namaFilePertama;

        $this->assertNotEmpty($namaFilePertama);
        $this->assertStringStartsWith("avatar_{$user->id}_", $namaFilePertama);
        $this->assertFileExists(public_path('uploads/avatars/'.$namaFilePertama));
        $this->assertTrue($user->hasAvatar());
        $this->assertStringContainsString('uploads/avatars/'.$namaFilePertama, $user->avatar_url);

        // Halaman profil menampilkan foto serta label formal Ubah Foto dan Hapus
        $this->actingAs($user)
            ->get(route('profil.edit'))
            ->assertOk()
            ->assertSee('Foto Profil')
            ->assertSee('Atur Foto Profil')
            ->assertSee('Ubah Foto')
            ->assertSee('Hapus')
            ->assertSee('uploads/avatars/'.$namaFilePertama);

        // 2. Upload foto kedua -> foto pertama wajib terhapus dari server
        $fotoKedua = UploadedFile::fake()->image('foto_kedua.png', 400, 400);

        $this->actingAs($user)
            ->post(route('profil.avatar.update'), [
                'avatar' => $fotoKedua,
            ])
            ->assertRedirect(route('profil.edit'))
            ->assertSessionHas('success');

        $user->refresh();
        $namaFileKedua = (string) $user->avatar;
        $this->createdAvatarFiles[] = $namaFileKedua;

        $this->assertNotSame($namaFilePertama, $namaFileKedua);
        $this->assertFileDoesNotExist(public_path('uploads/avatars/'.$namaFilePertama));
        $this->assertFileExists(public_path('uploads/avatars/'.$namaFileKedua));

        // 3. Hapus foto profil -> file kedua wajib terhapus & kolom avatar kembali null
        $this->actingAs($user)
            ->delete(route('profil.avatar.destroy'))
            ->assertRedirect(route('profil.edit'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNull($user->avatar);
        $this->assertFalse($user->hasAvatar());
        $this->assertFileDoesNotExist(public_path('uploads/avatars/'.$namaFileKedua));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $user->avatar_url);
    }

    public function test_validasi_ketat_menolak_non_gambar_format_tidak_didukung_dan_ukuran_lebih_dari_2mb(): void
    {
        $user = User::factory()->create([
            'role' => 'guru_mapel',
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);
        UserRole::query()->create(['user_id' => $user->id, 'role' => 'guru_mapel']);

        // Tanpa file
        $this->actingAs($user)
            ->from(route('profil.edit'))
            ->post(route('profil.avatar.update'), [])
            ->assertRedirect(route('profil.edit'))
            ->assertSessionHasErrors('avatar');

        // File PDF (bukan gambar)
        $dokumenPdf = UploadedFile::fake()->create('dokumen.pdf', 120, 'application/pdf');
        $this->actingAs($user)
            ->from(route('profil.edit'))
            ->post(route('profil.avatar.update'), ['avatar' => $dokumenPdf])
            ->assertRedirect(route('profil.edit'))
            ->assertSessionHasErrors(['avatar' => 'File yang diunggah wajib berupa gambar.']);

        // Ukuran > 2048 KB
        $gambarBesar = UploadedFile::fake()->image('besar.jpg', 800, 800)->size(2500);
        $this->actingAs($user)
            ->from(route('profil.edit'))
            ->post(route('profil.avatar.update'), ['avatar' => $gambarBesar])
            ->assertRedirect(route('profil.edit'))
            ->assertSessionHasErrors(['avatar' => 'Ukuran foto profil maksimal 2 MB (2048 KB).']);
    }
}
