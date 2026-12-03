<?php

namespace Tests\Feature;

use App\Models\Aspiration;
use App\Models\AspirationCategory;
use App\Models\Division;
use App\Models\DivisionMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        AspirationCategory::create([
            'kode_kategori' => 'SARPRAS',
            'nama_kategori' => 'Sarana & Prasarana Sekolah',
        ]);
    }

    public function test_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Selamat Datang Kembali');
    }

    public function test_register_page_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Buat Akun Baru');
    }

    public function test_user_can_login_with_username_or_email(): void
    {
        $user = User::create([
            'username' => 'rafi_admin',
            'email' => 'rafi@osis.id',
            'password' => Hash::make('password'),
            'role' => 'ketua',
        ]);

        $response = $this->post('/login', [
            'login' => 'rafi_admin',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_with_email(): void
    {
        $user = User::create([
            'username' => 'rafi_admin',
            'email' => 'rafi@osis.id',
            'password' => Hash::make('password'),
            'role' => 'ketua',
        ]);

        $this->post(route('login'), [
            'login' => 'rafi@osis.id',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_username_that_looks_like_email_can_still_be_used_for_login(): void
    {
        $user = User::create([
            'username' => 'rafi@osis.id',
            'email' => 'rafi.siswa@example.com',
            'password' => Hash::make('password'),
            'role' => 'anggota',
        ]);

        $this->post(route('login'), [
            'login' => 'rafi@osis.id',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_register_creates_umum_and_logs_in(): void
    {
        $this->post(route('register'), [
            'username' => 'siswa_baru',
            'email' => 'siswa.baru@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => 'on',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'username' => 'siswa_baru',
            'email' => 'siswa.baru@example.com',
            'role' => 'umum',
        ]);
        $this->assertAuthenticated();
    }

    public function test_umum_user_login_redirects_to_home_and_cannot_access_dashboard(): void
    {
        $user = User::create([
            'username' => 'warga_umum',
            'email' => 'umum@example.com',
            'password' => Hash::make('password'),
            'role' => 'umum',
        ]);

        $this->post(route('login'), [
            'login' => 'warga_umum',
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('home'));

        $this->actingAs($user)
            ->get(route('admin.profile.index'))
            ->assertRedirect(route('home'));

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Panel Admin')
            ->assertSee('Keluar');
    }

    public function test_logout_menghapus_sesi(): void
    {
        $user = User::create([
            'username' => 'user_logout',
            'email' => 'logout@osis.id',
            'password' => Hash::make('password'),
            'role' => 'anggota',
        ]);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_from_auth_pages(): void
    {
        $user = User::create([
            'username' => 'user_login',
            'email' => 'sudah.login@osis.id',
            'password' => Hash::make('password'),
            'role' => 'anggota',
        ]);

        $this->actingAs($user)->get(route('login'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($user)->get(route('register'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($user)->post(route('login'), [
            'login' => 'user_login',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->actingAs($user)->post(route('register'), [
            'username' => 'akun_lain',
            'email' => 'akun.lain@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => 'on',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseMissing('users', ['username' => 'akun_lain']);
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = User::create([
            'username' => 'admin_test',
            'email' => 'test@osis.id',
            'password' => Hash::make('password'),
            'role' => 'ketua',
        ]);

        $response = $this->actingAs($user)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Ikhtisar Dashboard');
    }

    public function test_koma_can_store_penilaian(): void
    {
        $user = User::create([
            'username' => 'penilai_user',
            'email' => 'penilai@osis.id',
            'password' => Hash::make('password'),
            'role' => 'koma',
        ]);

        $divisi = Division::create(['nama_sekbid' => 'Sekbid 1: Ketaqwaan']);
        $anggota = DivisionMember::create([
            'id_sekbid' => $divisi->id,
            'nama_anggota' => 'Ahmad Santoso',
        ]);

        $response = $this->actingAs($user)->post('/admin/penilaian', $this->payloadPenilaian($anggota));

        $response->assertRedirect(route('admin.penilaian'));
        $this->assertDatabaseHas('tr_penilaian', [
            'id_anggota_sekbid' => $anggota->id,
            'id_users' => $user->id_users,
        ]);
        $this->assertDatabaseHas('tb_aspek_penilaian', [
            'keaktifan_gds' => 'hadir',
            'nilai' => 100,
        ]);
    }

    public function test_penilaian_rejects_unknown_aspect_option(): void
    {
        $user = User::create([
            'username' => 'validator',
            'email' => 'validator@osis.id',
            'password' => Hash::make('password'),
            'role' => 'koma',
        ]);

        $divisi = Division::create(['nama_sekbid' => 'Sekbid 1: Ketaqwaan']);
        $anggota = DivisionMember::create(['id_sekbid' => $divisi->id, 'nama_anggota' => 'Ahmad Santoso']);

        $response = $this->actingAs($user)->post('/admin/penilaian', [
            ...$this->payloadPenilaian($anggota),
            'keaktifan_gds' => 'Sangat Baik',
        ]);

        $response->assertSessionHasErrors('keaktifan_gds');
        $this->assertDatabaseCount('tr_penilaian', 0);
    }

    public function test_ketua_can_update_aspirasi_status_and_tanggapan(): void
    {
        $user = User::create([
            'username' => 'komb_aspirasi',
            'email' => 'komb_asp@osis.id',
            'password' => Hash::make('password'),
            'role' => 'komb',
        ]);

        $aspirasi = Aspiration::create([
            'nama_pengirim' => 'Siswa XI',
            'judul_aspirasi' => 'Stopkontak Rusak',
            'deskripsi_aspirasi' => 'Stopkontak di kelas XI tidak berfungsi.',
            'status_aspirasi' => 'menunggu',
            'kode_kategori' => 'SARPRAS',
        ]);

        $response = $this->actingAs($user)->patch(route('admin.aspirasi.update', $aspirasi->id_aspirasi), [
            'status_aspirasi' => 'selesai',
            'tanggapan_mpk' => 'Sudah kami perbaiki minggu ini.',
            'catatan_internal' => 'Sudah substituusi baru.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tr_aspirasi', [
            'id_aspirasi' => $aspirasi->id_aspirasi,
            'status_aspirasi' => 'selesai',
            'tanggapan_mpk' => 'Sudah kami perbaiki minggu ini.',
            'id_users_penangan' => $user->id_users,
        ]);
    }

    /**
     * Payload penilaian valid untuk seluruh aspek.
     *
     * @return array<string, mixed>
     */
    private function payloadPenilaian(DivisionMember $anggota): array
    {
        return [
            'id_anggota_sekbid' => $anggota->id,
            'keaktifan_gds' => 'hadir',
            'piket_ro' => 'hadir',
            'kekompakan' => 'ramai aktif',
            'komunikasi' => 'baik responsif',
            'kehadiran_rapat' => 'tepat waktu',
            'kegiatan_progja' => 'sesuai job',
            'inisiatif_bantuan' => '1',
            'tanggal_penilaian' => now()->format('Y-m-d H:i:s'),
        ];
    }
}
