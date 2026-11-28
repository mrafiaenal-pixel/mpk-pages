<?php

namespace Tests\Feature;

use App\Models\DailyLife;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyLifeTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.daily-life.index'))
            ->assertRedirect(route('login'));
    }

    public function test_pengguna_bisa_menambah_aktivitas_lengkap(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.daily-life.store'), [
            'judul' => 'Mengaji pagi',
            'deskripsi' => 'Membaca surat Al-Kahfi setelah subuh.',
            'tanggal' => '2026-11-28',
            'kategori' => 'rutinitas_positif',
        ])->assertRedirect(route('admin.daily-life.index'));

        $this->assertDatabaseHas('daily_lives', [
            'id_users' => $user->id_users,
            'judul' => 'Mengaji pagi',
            'deskripsi' => 'Membaca surat Al-Kahfi setelah subuh.',
            'kategori' => 'rutinitas_positif',
        ]);

        $this->actingAs($user)->get(route('admin.daily-life.index'))
            ->assertOk()
            ->assertSee('Mengaji pagi')
            ->assertSee('Rutinitas Positif');
    }

    public function test_kategori_di_super_validasi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.daily-life.store'), [
            'judul' => 'Aktivitas kategori bebas',
            'deskripsi' => 'Deskripsi aktivitas.',
            'tanggal' => '2026-11-28',
            'kategori' => 'Rutinitas Positif',
        ])->assertSessionHasErrors('kategori');

        $this->assertDatabaseMissing('daily_lives', ['judul' => 'Aktivitas kategori bebas']);
    }

    public function test_pengguna_hanya_melihat_aktivitasnya_sendiri_terbaru_dan_10_per_halaman(): void
    {
        $user = User::factory()->create();
        $userLain = User::factory()->create();

        foreach (range(1, 11) as $nomor) {
            DailyLife::create([
                'id_users' => $user->id_users,
                'judul' => "Aktivitas Saya {$nomor}",
                'deskripsi' => "Deskripsi {$nomor}",
                'tanggal' => '2026-11-20',
                'kategori' => 'umum',
            ]);
        }

        DailyLife::create([
            'id_users' => $userLain->id_users,
            'judul' => 'Aktivitas ORANG LAIN',
            'deskripsi' => 'Tidak boleh terlihat.',
            'tanggal' => '2026-11-28',
            'kategori' => 'umum',
        ]);

        $this->actingAs($user)->get(route('admin.daily-life.index'))
            ->assertOk()
            ->assertDontSee('Aktivitas ORANG LAIN')
            ->assertViewHas('dailyLives', function ($dailyLives): bool {
                return $dailyLives->perPage() === 10
                    && $dailyLives->total() === 11
                    && $dailyLives->count() === 10
                    && $dailyLives->first()->judul === 'Aktivitas Saya 11';
            })
            ->assertViewHas('totalAktivitas', 11);
    }

    public function test_halaman_menampilkan_total_aktivitas_dan_rutinitas_positif(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 3) as $nomor) {
            DailyLife::create([
                'id_users' => $user->id_users,
                'judul' => "Aktivitas {$nomor}",
                'deskripsi' => "Deskripsi {$nomor}",
                'tanggal' => '2026-11-28',
                'kategori' => $nomor === 1 ? 'rutinitas_positif' : 'kegiatan',
            ]);
        }

        $this->actingAs($user)->get(route('admin.daily-life.index'))
            ->assertOk()
            ->assertViewHas('totalAktivitas', 3)
            ->assertViewHas('totalRutinitasPositif', 1);
    }

    public function test_pemilik_bisa_menghapus_aktivitasnya(): void
    {
        $user = User::factory()->create();
        $aktivitas = $this->buatAktivitas($user, 'Aktivitas milik saya');

        $this->actingAs($user)->delete(route('admin.daily-life.destroy', $aktivitas))
            ->assertRedirect(route('admin.daily-life.index'));

        $this->assertDatabaseMissing('daily_lives', ['id' => $aktivitas->id]);
    }

    public function test_aktivitas_milik_pengguna_lain_ditolak_403_termasuk_untuk_admin(): void
    {
        $pemilik = User::factory()->create();
        $aktivitas = $this->buatAktivitas($pemilik, 'Aktivitas milik orang lain');

        foreach (['anggota', 'admin'] as $peran) {
            $pencuri = User::factory()->withRole($peran)->create();

            $this->actingAs($pencuri)
                ->delete(route('admin.daily-life.destroy', $aktivitas))
                ->assertForbidden();
        }

        $this->assertDatabaseHas('daily_lives', ['id' => $aktivitas->id]);
    }

    private function buatAktivitas(User $user, string $judul): DailyLife
    {
        return DailyLife::create([
            'id_users' => $user->id_users,
            'judul' => $judul,
            'deskripsi' => 'Deskripsi aktivitas.',
            'tanggal' => '2026-11-28',
            'kategori' => 'umum',
        ]);
    }
}
