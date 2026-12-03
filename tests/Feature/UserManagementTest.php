<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $username): User
    {
        return User::create([
            'username' => $username,
            'email' => "{$username}@example.com",
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }

    public function test_hanya_admin_dan_guru_yang_dapat_mengakses_kelola_akun(): void
    {
        foreach (['admin', 'guru'] as $role) {
            $pengelola = $this->makeUser($role, "pengelola_{$role}");

            $this->actingAs($pengelola)
                ->get(route('admin.akun.index'))
                ->assertOk()
                ->assertSee('Kelola Akun');
        }

        foreach (['ketua', 'komc', 'komb', 'koma', 'anggota', 'bendahara'] as $role) {
            $pengurus = $this->makeUser($role, "user_{$role}");

            $this->actingAs($pengurus)
                ->get(route('admin.akun.index'))
                ->assertRedirect(route('admin.dashboard'));
        }

        $umum = $this->makeUser('umum', 'warga_biasa');
        $this->actingAs($umum)
            ->get(route('admin.akun.index'))
            ->assertRedirect(route('home'));
    }

    public function test_guru_dapat_menambahkan_akun_dan_mengatur_rolenya(): void
    {
        $guru = $this->makeUser('guru', 'guru_pembina');

        $this->actingAs($guru)
            ->post(route('admin.akun.store'), [
                'username' => 'komb_baru',
                'nama_lengkap' => 'Komisi B Baru',
                'email' => 'komb.baru@example.com',
                'role' => 'komb',
                'role_tambahan' => 'bendahara',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('admin.akun.index'));

        $this->assertDatabaseHas('users', [
            'username' => 'komb_baru',
            'role' => 'komb',
            'role_tambahan' => 'bendahara',
        ]);

        $akunBaru = User::where('username', 'komb_baru')->firstOrFail();

        $this->actingAs($guru)
            ->patch(route('admin.akun.update', $akunBaru), [
                'username' => 'komb_baru',
                'nama_lengkap' => 'Komisi B Baru',
                'email' => 'komb.baru@example.com',
                'role' => 'ketua',
                'role_tambahan' => '',
            ])
            ->assertRedirect(route('admin.akun.index'));

        $this->assertDatabaseHas('users', [
            'id_users' => $akunBaru->id_users,
            'role' => 'ketua',
            'role_tambahan' => null,
        ]);
    }

    public function test_admin_dapat_membuat_akun_baru_dengan_role_tertentu(): void
    {
        $admin = $this->makeUser('admin', 'admin_utama');

        $this->actingAs($admin)
            ->post(route('admin.akun.store'), [
                'username' => 'komc_baru',
                'nama_lengkap' => 'Komisi C Baru',
                'email' => 'komc.baru@example.com',
                'role' => 'komc',
                'role_tambahan' => 'bendahara',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('admin.akun.index'));

        $this->assertDatabaseHas('users', [
            'username' => 'komc_baru',
            'nama_lengkap' => 'Komisi C Baru',
            'email' => 'komc.baru@example.com',
            'role' => 'komc',
            'role_tambahan' => 'bendahara',
        ]);
    }

    public function test_admin_dapat_mengubah_role_akun_umum_menjadi_pengurus(): void
    {
        $admin = $this->makeUser('admin', 'admin_utama');
        $umum = $this->makeUser('umum', 'siswa_umum');

        $this->actingAs($admin)
            ->patch(route('admin.akun.update', $umum), [
                'username' => 'siswa_umum',
                'nama_lengkap' => 'Siswa Jadi Anggota',
                'email' => 'siswa_umum@example.com',
                'role' => 'anggota',
                'role_tambahan' => '',
            ])
            ->assertRedirect(route('admin.akun.index'));

        $this->assertDatabaseHas('users', [
            'id_users' => $umum->id_users,
            'role' => 'anggota',
            'nama_lengkap' => 'Siswa Jadi Anggota',
        ]);
    }

    public function test_admin_dapat_menghapus_akun_lain_tetapi_tidak_akun_sendiri(): void
    {
        $admin = $this->makeUser('admin', 'admin_utama');
        $umum = $this->makeUser('umum', 'siswa_umum');

        $this->actingAs($admin)
            ->delete(route('admin.akun.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id_users' => $admin->id_users]);

        $this->actingAs($admin)
            ->delete(route('admin.akun.destroy', $umum))
            ->assertRedirect(route('admin.akun.index'));

        $this->assertDatabaseMissing('users', ['id_users' => $umum->id_users]);
    }
}
