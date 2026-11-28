<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tidak_dapat_mengakses_halaman_profil(): void
    {
        $this->get(route('admin.profile.index'))
            ->assertRedirect(route('login'));

        $this->put(route('admin.profile.update'), ['username' => 'tamu_baru'])
            ->assertRedirect(route('login'));
    }

    public function test_halaman_profil_menampilkan_data_akun_sendiri(): void
    {
        $user = User::factory()->create([
            'nama_lengkap' => 'Rafi Pratama',
            'username' => 'rafi_profil',
            'email' => 'rafi@osis.id',
        ]);
        $userLain = User::factory()->create([
            'nama_lengkap' => 'Orang Lain Profil',
            'username' => 'orang_lain_profil',
            'email' => 'lain@osis.id',
        ]);

        $this->actingAs($user)->get(route('admin.profile.index'))
            ->assertOk()
            ->assertSee('Rafi Pratama')
            ->assertSee('rafi_profil')
            ->assertSee('rafi@osis.id')
            ->assertDontSee('orang_lain_profil')
            ->assertDontSee('name="role"', false)
            ->assertDontSee('name="id_sekbid"', false);
    }

    public function test_pengguna_dapat_mengubah_nama_username_dan_email(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password_lama')]);

        $this->actingAs($user)->put(route('admin.profile.update'), [
            'nama_lengkap' => 'Nama Baru',
            'username' => 'username_baru',
            'email' => 'baru@osis.id',
        ])->assertRedirect(route('admin.profile.index'));

        $this->assertDatabaseHas('users', [
            'id_users' => $user->id_users,
            'nama_lengkap' => 'Nama Baru',
            'username' => 'username_baru',
            'email' => 'baru@osis.id',
        ]);
        $this->assertTrue(Hash::check('password_lama', $user->fresh()->password));
    }

    public function test_username_dan_email_harus_unik_tapi_boleh_sama_dengan_dirinya(): void
    {
        $user = User::factory()->create([
            'username' => 'rafi_unik',
            'email' => 'rafi@unis.id',
        ]);
        User::factory()->create([
            'username' => 'duplikat_unik',
            'email' => 'duplikat@unis.id',
        ]);

        $this->actingAs($user)->put(route('admin.profile.update'), [
            'username' => 'duplikat_unik',
            'email' => 'rafi@unis.id',
        ])->assertSessionHasErrors('username');

        $this->actingAs($user)->put(route('admin.profile.update'), [
            'username' => 'rafi_unik',
            'email' => 'duplikat@unis.id',
        ])->assertSessionHasErrors('email');

        $this->actingAs($user)->put(route('admin.profile.update'), [
            'nama_lengkap' => 'Rafi Unik',
            'username' => 'rafi_unik',
            'email' => 'rafi@unis.id',
        ])->assertSessionHasNoErrors();

        $this->assertSame('rafi_unik', $user->fresh()->username);
    }

    public function test_password_baru_membutuhkan_password_lama_yang_benar(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password_lama')]);

        $this->actingAs($user)->put(route('admin.profile.update'), [
            'nama_lengkap' => 'Nama Setelah Edit',
            'username' => $user->username,
            'email' => $user->email,
            'current_password' => 'salah',
            'new_password' => 'password_baru',
            'new_password_confirmation' => 'password_baru',
        ])->assertSessionHasErrors('current_password')
            ->assertSessionHasInput('nama_lengkap', 'Nama Setelah Edit');

        $this->assertTrue(Hash::check('password_lama', $user->fresh()->password));
        $this->assertSame($user->nama_lengkap, $user->fresh()->nama_lengkap);
    }

    public function test_pengguna_dapat_mengubah_password_dengan_konfirmasi(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password_lama')]);

        $this->actingAs($user)->put(route('admin.profile.update'), [
            'username' => $user->username,
            'email' => $user->email,
            'current_password' => 'password_lama',
            'new_password' => 'password_baru',
            'new_password_confirmation' => 'password_baru',
        ])->assertRedirect(route('admin.profile.index'));

        $user->refresh();
        $this->assertTrue(Hash::check('password_baru', $user->password));
        $this->assertFalse(Hash::check('password_lama', $user->password));
    }

    public function test_konfirmasi_password_tidak_cocok_ditolak(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password_lama')]);

        $this->actingAs($user)->put(route('admin.profile.update'), [
            'username' => $user->username,
            'email' => $user->email,
            'current_password' => 'password_lama',
            'new_password' => 'password_baru',
            'new_password_confirmation' => 'password_beda',
        ])->assertSessionHasErrors('new_password');

        $this->assertTrue(Hash::check('password_lama', $user->fresh()->password));
    }

    public function test_update_profil_tidak_mengubah_role_atau_penugasan_sekbid(): void
    {
        $divisi = Division::create(['nama_sekbid' => 'Sekbid Profil']);
        $user = User::factory()->create([
            'role' => 'komc',
            'role_tambahan' => 'bendahara',
            'id_sekbid' => $divisi->id,
        ]);

        $this->actingAs($user)->put(route('admin.profile.update'), [
            'nama_lengkap' => 'Profil Aman',
            'username' => $user->username,
            'email' => $user->email,
            'role' => 'admin',
            'role_tambahan' => 'ketua',
            'id_sekbid' => null,
        ])->assertRedirect(route('admin.profile.index'));

        $this->assertDatabaseHas('users', [
            'id_users' => $user->id_users,
            'nama_lengkap' => 'Profil Aman',
            'role' => 'komc',
            'role_tambahan' => 'bendahara',
            'id_sekbid' => $divisi->id,
        ]);
    }
}
