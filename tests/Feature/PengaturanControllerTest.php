<?php

namespace Tests\Feature;

use App\Models\ProfilKepengurusan;
use App\Models\SchoolProfile;
use App\Models\User;
use App\Models\VissionMission;
use App\Services\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class PengaturanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengurus_baru_tersimpan_bersama_pengurus_yang_sudah_ada(): void
    {
        $existing = ProfilKepengurusan::create([
            'nama_pengurus' => 'Pengurus Lama',
            'jabatan_pengurus' => 'Ketua Umum',
            'komisi_pengurus' => 'Pimpinan Inti',
        ]);

        $user = $this->userWithRole('ketua');

        $payload = [
            'singkatan' => 'MPR',
            'nama_lengkap' => 'Majelis Perwakilan Rapat',
            'nama_sekolah' => 'SMK Wikrama Bogor',
            'email_sekolah' => 'mpr@example.test',
            'descripsi_profile' => 'Profil organisasi.',
            'visi' => 'Visi organisasi.',
            'misi' => "Misi satu.\nMisi dua.",
            'maksimal_calon' => 8,
            'komisi' => [
                ['kode' => 'A', 'nama' => 'Komisi A', 'deskripsi' => 'Tata kelola'],
                ['kode' => 'B', 'nama' => 'Komisi B', 'deskripsi' => 'Aspirasi'],
                ['kode' => 'C', 'nama' => 'Komisi C', 'deskripsi' => 'Pengawasan'],
            ],
            'pengurus' => [
                [
                    'id' => $existing->id,
                    'nama_pengurus' => 'Pengurus Lama',
                    'jabatan_pengurus' => 'Ketua Umum',
                    'komisi_pengurus' => 'Pimpinan Inti',
                ],
                [
                    'id' => '',
                    'nama_pengurus' => 'Pengurus Baru',
                    'jabatan_pengurus' => 'Sekretaris',
                    'komisi_pengurus' => 'Komisi A',
                ],
            ],
        ];

        $this->actingAs($user)
            ->put(route('admin.pengaturan.update'), $payload)
            ->assertRedirect(route('admin.pengaturan.index'));

        $this->assertDatabaseHas('tb_profil_kepengurusan', [
            'id' => $existing->id,
            'nama_pengurus' => 'Pengurus Lama',
        ]);
        $this->assertDatabaseHas('tb_profil_kepengurusan', [
            'nama_pengurus' => 'Pengurus Baru',
            'jabatan_pengurus' => 'Sekretaris',
            'komisi_pengurus' => 'Komisi A',
        ]);
        $this->assertSame(2, ProfilKepengurusan::count());
    }

    public function test_kuota_calon_tersimpan_dan_divalidasi(): void
    {
        $user = $this->userWithRole('ketua');
        $payload = [
            'singkatan' => 'MPR',
            'nama_lengkap' => 'Majelis Perwakilan Rapat',
            'nama_sekolah' => 'SMK Wikrama Bogor',
            'email_sekolah' => 'mpr@example.test',
            'visi' => 'Visi organisasi.',
            'misi' => 'Misi organisasi.',
            'maksimal_calon' => 7,
            'komisi' => [
                ['kode' => 'A', 'nama' => 'Komisi A', 'deskripsi' => 'Tata kelola'],
                ['kode' => 'B', 'nama' => 'Komisi B', 'deskripsi' => 'Aspirasi'],
                ['kode' => 'C', 'nama' => 'Komisi C', 'deskripsi' => 'Pengawasan'],
            ],
            'pengurus' => [
                [
                    'id' => '',
                    'nama_pengurus' => 'Pengurus Satu',
                    'jabatan_pengurus' => 'Ketua Umum',
                    'komisi_pengurus' => 'Pimpinan Inti',
                ],
            ],
        ];

        $this->actingAs($user)
            ->put(route('admin.pengaturan.update'), $payload)
            ->assertRedirect(route('admin.pengaturan.index'));

        $this->assertDatabaseHas('tb_profile_sekolah', ['maksimal_calon' => 7]);

        $payload['maksimal_calon'] = 0;

        $this->actingAs($user)
            ->put(route('admin.pengaturan.update'), $payload)
            ->assertSessionHasErrors('maksimal_calon');
    }

    public function test_halaman_profil_mpr_memakai_data_alpine_yang_valid(): void
    {
        ProfilKepengurusan::create([
            'nama_pengurus' => 'Pengurus Lama',
            'jabatan_pengurus' => 'Ketua Umum',
            'komisi_pengurus' => 'Pimpinan Inti',
        ]);

        $response = $this->actingAs($this->userWithRole('ketua'))
            ->get(route('admin.pengaturan.index'));

        $response->assertOk()
            ->assertSee('Pengurus Lama')
            ->assertSee('x-data="{ pengurus: JSON.parse(', false)
            ->assertDontSee('x-data="{ pengurus: [{', false);
    }

    public function test_satu_form_menyimpan_seluruh_pengaturan_organisasi(): void
    {
        $payload = $this->payload([
            'misi' => " Misi satu. \r\n\r\nMisi dua.\n0 \n",
            'komisi' => [
                ['kode' => 'C', 'nama' => 'Komisi C', 'deskripsi' => 'Pengawasan'],
                ['kode' => 'A', 'nama' => 'Komisi A', 'deskripsi' => 'Tata kelola'],
                ['kode' => 'B', 'nama' => 'Komisi B', 'deskripsi' => 'Aspirasi'],
            ],
        ]);

        $this->actingAs($this->userWithRole('ketua'))
            ->put(route('admin.pengaturan.update'), $payload)
            ->assertRedirect(route('admin.pengaturan.index'));

        $profil = SchoolProfile::firstOrFail();
        $this->assertSame('MPX', $profil->nama_mpk);
        $this->assertSame('Majelis Permusyawaratan X', $profil->nama_lengkap);
        $this->assertSame('SMK Wikrama Bogor', $profil->nama_sekolah);
        $this->assertSame('mpk@example.test', $profil->email_sekolah);
        $this->assertSame('Profil organisasi.', $profil->descripsi_profile);
        $this->assertSame(8, $profil->maksimal_calon);
        $this->assertSame([
            ['kode' => 'A', 'nama' => 'Komisi A', 'deskripsi' => 'Tata kelola'],
            ['kode' => 'B', 'nama' => 'Komisi B', 'deskripsi' => 'Aspirasi'],
            ['kode' => 'C', 'nama' => 'Komisi C', 'deskripsi' => 'Pengawasan'],
        ], $profil->komisi);

        $visiMisi = VissionMission::firstOrFail();
        $this->assertSame('Visi organisasi.', $visiMisi->visi);
        $this->assertSame("Misi satu.\nMisi dua.\n0", $visiMisi->misi);
    }

    public function test_site_settings_memaksa_tiga_komisi_a_b_c(): void
    {
        SchoolProfile::create([
            'nama_sekolah' => 'SMK Wikrama Bogor',
            'email_sekolah' => 'sekolah@example.test',
            'nama_mpk' => 'MPX',
            'nama_lengkap' => 'Majelis Permusyawaratan X',
            'komisi' => [
                ['kode' => 'a', 'nama' => 'Komisi Utama'],
                ['kode' => 'X', 'nama' => 'Komisi Asing'],
            ],
        ]);

        $site = SiteSettings::resolve();

        $this->assertSame(['A', 'B', 'C'], $site->komisi->pluck('kode')->all());
        $this->assertSame('Komisi Utama', $site->komisi->firstWhere('kode', 'A')['nama']);
        $this->assertSame('Jembatan antara Siswa dan Sekolah', $site->komisi->firstWhere('kode', 'B')['deskripsi']);
        $this->assertSame('Pengawasan & Evaluasi', $site->komisi->firstWhere('kode', 'C')['deskripsi']);
    }

    public function test_komisi_harus_tepat_tiga_dengan_kode_a_b_c_yang_unik(): void
    {
        $user = $this->userWithRole('ketua');

        $this->actingAs($user)
            ->put(route('admin.pengaturan.update'), $this->payload([
                'komisi' => [
                    ['kode' => 'A', 'nama' => 'Komisi A', 'deskripsi' => 'Tata kelola'],
                    ['kode' => 'A', 'nama' => 'Komisi A dua', 'deskripsi' => 'Aspirasi'],
                    ['kode' => 'B', 'nama' => 'Komisi B', 'deskripsi' => 'Pengawasan'],
                ],
            ]))
            ->assertSessionHasErrors('komisi.1.kode');

        $this->actingAs($user)
            ->put(route('admin.pengaturan.update'), $this->payload([
                'komisi' => [
                    ['kode' => 'A', 'nama' => 'Komisi A', 'deskripsi' => 'Tata kelola'],
                    ['kode' => 'B', 'nama' => 'Komisi B', 'deskripsi' => 'Aspirasi'],
                ],
            ]))
            ->assertSessionHasErrors('komisi');

        $this->assertDatabaseCount('tb_profile_sekolah', 0);
        $this->assertDatabaseCount('tb_visi_misi', 0);
    }

    public function test_daftar_pengurus_bisa_dikurangi_dan_dibatasi_30_orang(): void
    {
        $pengurus = [];
        foreach (range(1, 3) as $nomor) {
            $pengurus[] = ProfilKepengurusan::create([
                'nama_pengurus' => "Pengurus {$nomor}",
                'jabatan_pengurus' => 'Staf',
                'komisi_pengurus' => 'Pimpinan Inti',
            ]);
        }

        $this->actingAs($this->userWithRole('ketua'))
            ->put(route('admin.pengaturan.update'), $this->payload([
                'pengurus' => [[
                    'id' => $pengurus[2]->id,
                    'nama_pengurus' => 'Pengurus 3',
                    'jabatan_pengurus' => 'Ketua Umum',
                    'komisi_pengurus' => 'Pimpinan Inti',
                ]],
            ]))
            ->assertRedirect(route('admin.pengaturan.index'));

        $this->assertSame(1, ProfilKepengurusan::count());
        $this->assertDatabaseHas('tb_profil_kepengurusan', ['id' => $pengurus[2]->id]);

        $pengurusBerlebih = [];
        foreach (range(1, 31) as $nomor) {
            $pengurusBerlebih[] = [
                'id' => '',
                'nama_pengurus' => "Pengurus Tambahan {$nomor}",
                'jabatan_pengurus' => 'Staf',
                'komisi_pengurus' => 'Pimpinan Inti',
            ];
        }

        $this->actingAs($this->userWithRole('ketua'))
            ->put(route('admin.pengaturan.update'), $this->payload(['pengurus' => $pengurusBerlebih]))
            ->assertSessionHasErrors('pengurus');

        $this->assertSame(1, ProfilKepengurusan::count());
    }

    public function test_kegagalan_menyimpan_pengurus_menggulirkan_seluruh_transaksi(): void
    {
        $event = 'eloquent.creating: '.ProfilKepengurusan::class;
        $dispatcher = ProfilKepengurusan::getEventDispatcher();
        $dispatcher->listen($event, function (): void {
            throw new RuntimeException('Gagal menyimpan pengurus.');
        });

        $gagal = false;
        try {
            $this->withoutExceptionHandling()
                ->actingAs($this->userWithRole('ketua'))
                ->put(route('admin.pengaturan.update'), $this->payload());
        } catch (RuntimeException) {
            $gagal = true;
        } finally {
            $dispatcher->forget($event);
        }

        $this->assertTrue($gagal);
        $this->assertDatabaseCount('tb_profile_sekolah', 0);
        $this->assertDatabaseCount('tb_visi_misi', 0);
        $this->assertDatabaseCount('tb_profil_kepengurusan', 0);
    }

    public function test_perubahan_langsung_dipakai_di_tampilan_publik_dan_admin(): void
    {
        $user = $this->userWithRole('ketua');

        $this->actingAs($user)
            ->put(route('admin.pengaturan.update'), $this->payload([
                'nama_lengkap' => 'Majelis Permusyawaratan X',
                'nama_sekolah' => 'SMK Nusantara',
                'email_sekolah' => 'mpk@nusantara.test',
                'descripsi_profile' => 'Deskripsi baru organisasi.',
                'visi' => 'Visi baru organisasi.',
                'misi' => "Misi baru satu\nMisi baru dua",
                'komisi' => [
                    ['kode' => 'A', 'nama' => 'Komisi Tata Kelola', 'deskripsi' => 'Fokus tata kelola'],
                    ['kode' => 'B', 'nama' => 'Komisi Aspirasi', 'deskripsi' => 'Fokus aspirasi'],
                    ['kode' => 'C', 'nama' => 'Komisi Pengawasan', 'deskripsi' => 'Fokus pengawasan'],
                ],
                'pengurus' => [[
                    'id' => '',
                    'nama_pengurus' => 'Pengurus Baru',
                    'jabatan_pengurus' => 'Ketua Umum',
                    'komisi_pengurus' => 'Pimpinan Inti',
                ]],
            ]))
            ->assertRedirect(route('admin.pengaturan.index'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('MPX')
            ->assertSee('Majelis Permusyawaratan X')
            ->assertSee('SMK Nusantara')
            ->assertSee('mpk@nusantara.test')
            ->assertSee('Deskripsi baru organisasi.')
            ->assertSee('Visi baru organisasi.')
            ->assertSee('Misi baru satu')
            ->assertSee('Komisi Tata Kelola')
            ->assertSee('Fokus tata kelola')
            ->assertSee('Pengurus Baru');

        $this->actingAs($user)
            ->get(route('admin.pengaturan.index'))
            ->assertOk()
            ->assertSee('Profil MPX')
            ->assertSee('Struktur Pengurus MPX')
            ->assertSee('Komisi Tata Kelola')
            ->assertSee('<option value="Komisi Tata Kelola">', false)
            ->assertSee(':disabled="pengurus.length >= 30"', false)
            ->assertSee('Pengurus Baru');

        $this->actingAs($user)
            ->get(route('admin.anggota.index'))
            ->assertOk()
            ->assertSee('struktur pengurus MPX')
            ->assertSee('Profil MPX');

        $this->actingAs($user)
            ->get(route('admin.pemilu.index'))
            ->assertOk()
            ->assertSee('Profil MPX');

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<span>Profil MPX</span>', false);
    }

    public function test_penulisan_pengaturan_hanya_untuk_pengurus_berhak(): void
    {
        foreach (['ketua', 'komc', 'admin'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->put(route('admin.pengaturan.update'), $this->payload())
                ->assertRedirect(route('admin.pengaturan.index'));
        }

        foreach (['koma', 'komb', 'guru', 'bendahara', 'anggota'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->put(route('admin.pengaturan.update'), $this->payload())
                ->assertRedirect(route('admin.dashboard'))
                ->assertSessionHas('error');
        }
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'singkatan' => 'MPX',
            'nama_lengkap' => 'Majelis Permusyawaratan X',
            'nama_sekolah' => 'SMK Wikrama Bogor',
            'email_sekolah' => 'mpk@example.test',
            'descripsi_profile' => 'Profil organisasi.',
            'visi' => 'Visi organisasi.',
            'misi' => "Misi satu.\nMisi dua.",
            'maksimal_calon' => 8,
            'komisi' => [
                ['kode' => 'A', 'nama' => 'Komisi A', 'deskripsi' => 'Tata kelola'],
                ['kode' => 'B', 'nama' => 'Komisi B', 'deskripsi' => 'Aspirasi'],
                ['kode' => 'C', 'nama' => 'Komisi C', 'deskripsi' => 'Pengawasan'],
            ],
            'pengurus' => [[
                'id' => '',
                'nama_pengurus' => 'Pengurus Satu',
                'jabatan_pengurus' => 'Ketua Umum',
                'komisi_pengurus' => 'Pimpinan Inti',
            ]],
        ], $overrides);
    }

    private function userWithRole(string $role): User
    {
        return User::create([
            'username' => 'user_'.$role.'_'.fake()->unique()->numberBetween(10000, 99999),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }
}
