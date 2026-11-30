<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\DivisionMember;
use App\Models\ProfilKepengurusan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoProfilAnggotaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_foto_anggota_tersimpan_dan_tampil_di_admin_serta_publik(): void
    {
        $division = Division::create(['nama_sekbid' => 'Sekbid 1: Ketaqwaan']);

        $this->actingAs($this->userWithRole('ketua'))
            ->post(route('admin.anggota.store'), [
                'nama_anggota' => 'Anggota Berfoto',
                'id_sekbid' => $division->id,
                'foto' => UploadedFile::fake()->image('anggota.jpg'),
            ])
            ->assertRedirect(route('admin.anggota.index'));

        $member = DivisionMember::query()->firstOrFail();
        $urlFoto = Storage::disk('public')->url($member->foto);

        $this->assertNotNull($member->foto);
        $this->assertStringStartsWith('anggota/', $member->foto);
        Storage::disk('public')->assertExists($member->foto);

        $this->actingAs($this->userWithRole('ketua'))
            ->get(route('admin.anggota.index'))
            ->assertOk()
            ->assertSee($urlFoto, false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Anggota Berfoto')
            ->assertSee($urlFoto, false);
    }

    public function test_foto_anggota_dihapus_dari_storage_saat_data_anggota_dihapus(): void
    {
        $division = Division::create(['nama_sekbid' => 'Sekbid 2: Kreativitas']);
        $foto = UploadedFile::fake()->image('anggota.jpg')->store('anggota', 'public');

        $member = DivisionMember::create([
            'id_sekbid' => $division->id,
            'nama_anggota' => 'Anggota Hapus Foto',
            'foto' => $foto,
        ]);

        $this->actingAs($this->userWithRole('ketua'))
            ->delete(route('admin.anggota.destroy', $member))
            ->assertRedirect(route('admin.anggota.index'));

        $this->assertDatabaseMissing('tb_anggota_sekbid', ['id' => $member->id]);
        Storage::disk('public')->assertMissing($foto);
    }

    public function test_upload_foto_anggota_menolak_file_bukan_gambar(): void
    {
        $division = Division::create(['nama_sekbid' => 'Sekbid 3: Olahraga']);

        $this->actingAs($this->userWithRole('ketua'))
            ->post(route('admin.anggota.store'), [
                'nama_anggota' => 'Anggota Pdf',
                'id_sekbid' => $division->id,
                'foto' => UploadedFile::fake()->create('anggota.pdf', 32, 'application/pdf'),
            ])
            ->assertSessionHasErrors('foto');

        $this->assertSame(0, DivisionMember::count());
    }

    public function test_foto_anggota_dapat_diunggah_lewat_halaman_sekbid(): void
    {
        $division = Division::create(['nama_sekbid' => 'Sekbid 4: Kesenian']);

        $this->actingAs($this->userWithRole('ketua'))
            ->post(route('admin.sekbid.members.store', $division), [
                'nama_anggota' => 'Anggota Sekbid Berfoto',
                'foto' => UploadedFile::fake()->image('sekbid.png'),
            ])
            ->assertRedirect(route('admin.sekbid'));

        $member = DivisionMember::query()->firstOrFail();
        Storage::disk('public')->assertExists($member->foto);

        $this->actingAs($this->userWithRole('ketua'))
            ->get(route('admin.sekbid'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($member->foto), false);
    }

    public function test_foto_profil_pengguna_diperbarui_dan_foto_lama_dihapus(): void
    {
        $fotoLama = UploadedFile::fake()->image('lama.jpg')->store('profile', 'public');
        $user = User::factory()->create([
            'nama_lengkap' => 'Pengurus Berfoto',
            'foto' => $fotoLama,
        ]);

        $this->actingAs($user)
            ->put(route('admin.profile.update'), [
                'nama_lengkap' => 'Pengurus Berfoto',
                'username' => $user->username,
                'email' => $user->email,
                'foto' => UploadedFile::fake()->image('baru.png'),
            ])
            ->assertRedirect(route('admin.profile.index'));

        $user->refresh();

        $this->assertNotSame($fotoLama, $user->foto);
        Storage::disk('public')->assertMissing($fotoLama);
        Storage::disk('public')->assertExists($user->foto);

        $this->actingAs($user)
            ->get(route('admin.profile.index'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($user->foto), false);
    }

    public function test_foto_pengurus_publik_tersimpan_dan_tampil_di_landing_page(): void
    {
        $fotoLama = UploadedFile::fake()->image('pengurus-lama.jpg')->store('pengurus', 'public');
        $pengurus = ProfilKepengurusan::create([
            'nama_pengurus' => 'Ketua Umum',
            'jabatan_pengurus' => 'Ketua Umum',
            'komisi_pengurus' => 'Pimpinan Inti',
            'foto' => $fotoLama,
        ]);

        $this->actingAs($this->userWithRole('ketua'))
            ->put(route('admin.pengaturan.update'), $this->pengaturanPayload([
                [
                    'id' => $pengurus->id,
                    'nama_pengurus' => 'Ketua Umum',
                    'jabatan_pengurus' => 'Ketua Umum',
                    'komisi_pengurus' => 'Pimpinan Inti',
                    'foto' => UploadedFile::fake()->image('pengurus-baru.png'),
                ],
            ]))
            ->assertRedirect(route('admin.pengaturan.index'));

        $pengurus->refresh();

        $this->assertNotSame($fotoLama, $pengurus->foto);
        Storage::disk('public')->assertMissing($fotoLama);
        Storage::disk('public')->assertExists($pengurus->foto);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Ketua Umum')
            ->assertSee(Storage::disk('public')->url($pengurus->foto), false);
    }

    public function test_foto_pengurus_publik_dapat_dihapus(): void
    {
        $foto = UploadedFile::fake()->image('pengurus.jpg')->store('pengurus', 'public');
        $pengurus = ProfilKepengurusan::create([
            'nama_pengurus' => 'Sekretaris',
            'jabatan_pengurus' => 'Sekretaris Umum',
            'komisi_pengurus' => 'Pimpinan Inti',
            'foto' => $foto,
        ]);

        $this->actingAs($this->userWithRole('ketua'))
            ->put(route('admin.pengaturan.update'), $this->pengaturanPayload([
                [
                    'id' => $pengurus->id,
                    'nama_pengurus' => 'Sekretaris',
                    'jabatan_pengurus' => 'Sekretaris Umum',
                    'komisi_pengurus' => 'Pimpinan Inti',
                    'hapus_foto' => 1,
                ],
            ]))
            ->assertRedirect(route('admin.pengaturan.index'));

        $this->assertNull($pengurus->refresh()->foto);
        Storage::disk('public')->assertMissing($foto);
    }

    /**
     * @param  array<int, array<string, mixed>>  $pengurus
     * @return array<string, mixed>
     */
    private function pengaturanPayload(array $pengurus): array
    {
        return [
            'singkatan' => 'MPR',
            'nama_lengkap' => 'Majelis Perwakilan Rapat',
            'nama_sekolah' => 'SMK Wikrama Bogor',
            'email_sekolah' => 'mpr@example.test',
            'visi' => 'Visi organisasi.',
            'misi' => 'Misi organisasi.',
            'maksimal_calon' => 8,
            'komisi' => [
                ['kode' => 'A', 'nama' => 'Komisi A', 'deskripsi' => 'Tata kelola'],
                ['kode' => 'B', 'nama' => 'Komisi B', 'deskripsi' => 'Aspirasi'],
                ['kode' => 'C', 'nama' => 'Komisi C', 'deskripsi' => 'Pengawasan'],
            ],
            'pengurus' => $pengurus,
        ];
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->withRole($role)->create([
            'nama_lengkap' => 'User '.$role,
        ]);
    }
}
