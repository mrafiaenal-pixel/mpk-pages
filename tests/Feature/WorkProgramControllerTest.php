<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkProgram;
use App\Services\SiteSettings;
use App\Services\WorkProgramStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkProgramControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $pengurus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengurus = $this->userWithRole('ketua');
    }

    public function test_daftar_kegiatan_memiliki_filter_pencarian_dan_paginasi_sepuluh(): void
    {
        foreach (range(1, 12) as $nomor) {
            $this->buatKegiatan(sprintf('Progja A%02d', $nomor));
        }
        $this->buatKegiatan('Progja Berjalan Unik', 'sedang_berjalan', 'Deskripsi Unik Berjalan');
        $this->buatKegiatan('Progja Selesai Unik', 'selesai', 'Deskripsi Unik Selesai');
        $this->buatKegiatan('Progja Batal', 'batal', 'Deskripsi biasa');

        $response = $this->actingAs($this->pengurus)->get(route('admin.kegiatan'));

        $response->assertOk()
            ->assertViewHas('kegiatans', fn ($rows): bool => $rows->count() === 10 && $rows->perPage() === 10)
            ->assertViewHas('search', '')
            ->assertSee('Progja A12')
            ->assertSee('Progja A11')
            ->assertSee('Progja A10')
            ->assertDontSee('Progja A05')
            ->assertDontSee('Progja A04');

        $this->actingAs($this->pengurus)
            ->get(route('admin.kegiatan', ['status' => 'berjalan']))
            ->assertOk()
            ->assertViewHas('kegiatans', fn ($rows): bool => $rows->pluck('nama_progja')->all() === ['Progja Berjalan Unik'])
            ->assertSee('Progja Berjalan Unik')
            ->assertDontSee('Progja Selesai Unik');

        $this->actingAs($this->pengurus)
            ->get(route('admin.kegiatan', ['status' => 'terlaksana']))
            ->assertOk()
            ->assertViewHas('kegiatans', fn ($rows): bool => $rows->pluck('nama_progja')->all() === ['Progja Selesai Unik']);

        $this->actingAs($this->pengurus)
            ->get(route('admin.kegiatan', ['status' => 'batal']))
            ->assertOk()
            ->assertViewHas('kegiatans', fn ($rows): bool => $rows->pluck('nama_progja')->all() === ['Progja Batal']);

        $this->actingAs($this->pengurus)
            ->get(route('admin.kegiatan', ['q' => 'Deskripsi Unik']))
            ->assertOk()
            ->assertViewHas('search', 'Deskripsi Unik')
            ->assertViewHas('kegiatans', fn ($rows): bool => $rows->count() === 2)
            ->assertSee('Progja Berjalan Unik')
            ->assertSee('Progja Selesai Unik')
            ->assertSee('name="q" value="Deskripsi Unik"', false);
    }

    public function test_pencarian_mendukung_nol_dan_karakter_wildcard_sebagai_teks_literal(): void
    {
        $this->buatKegiatan('Progja 0', 'rencana', 'Deskripsi 100% selesai');
        $this->buatKegiatan('Progja Lain', 'rencana', 'Deskripsi biasa');

        $this->actingAs($this->pengurus)
            ->get(route('admin.kegiatan', ['q' => '0']))
            ->assertOk()
            ->assertViewHas('kegiatans', fn ($rows): bool => $rows->pluck('nama_progja')->all() === ['Progja 0']);

        $this->actingAs($this->pengurus)
            ->get(route('admin.kegiatan', ['q' => '%']))
            ->assertOk()
            ->assertViewHas('kegiatans', fn ($rows): bool => $rows->pluck('nama_progja')->all() === ['Progja 0']);
    }

    public function test_kartu_ringkasan_menghitung_semua_kelompok_status(): void
    {
        foreach (['rencana', 'belum_terlaksana', 'berjalan', 'sedang_berjalan', 'terlaksana', 'selesai', 'batal'] as $index => $status) {
            $this->buatKegiatan('Progja Status '.($index + 1), $status);
        }

        $this->actingAs($this->pengurus)
            ->get(route('admin.kegiatan'))
            ->assertOk()
            ->assertViewHas('statistik', [
                'total' => 7,
                'rencana' => 2,
                'berjalan' => 2,
                'terlaksana' => 2,
                'batal' => 1,
            ])
            ->assertSee('Total Kegiatan')
            ->assertSee('Rencana')
            ->assertSee('Berjalan')
            ->assertSee('Terlaksana')
            ->assertSee('Batal');
    }

    public function test_pengurus_bisa_tambah_ubah_hapus_dan_nama_kegiatan_harus_unik(): void
    {
        $this->actingAs($this->pengurus)->post(route('admin.kegiatan.store'), [
            'nama_progja' => 'Progja Baru',
            'deskripsi_progja' => 'Deskripsi baru.',
            'status_progja' => 'rencana',
        ])->assertRedirect(route('admin.kegiatan'));

        $kegiatan = WorkProgram::where('nama_progja', 'Progja Baru')->firstOrFail();
        $this->assertDatabaseHas('tb_program_kerja', ['id' => $kegiatan->id, 'status_progja' => 'rencana']);

        $this->actingAs($this->pengurus)->post(route('admin.kegiatan.store'), [
            'nama_progja' => 'Progja Baru',
            'deskripsi_progja' => 'Deskripsi duplikat.',
            'status_progja' => 'rencana',
        ])->assertSessionHasErrors('nama_progja');

        $this->actingAs($this->pengurus)->patch(route('admin.kegiatan.update', $kegiatan), [
            'nama_progja' => 'Progja Baru',
            'deskripsi_progja' => 'Deskripsi diperbarui.',
            'status_progja' => 'selesai',
        ])->assertRedirect(route('admin.kegiatan'));

        $this->assertSame('selesai', $kegiatan->fresh()->status_progja);
        $this->assertSame('Deskripsi diperbarui.', $kegiatan->fresh()->deskripsi_progja);

        $this->actingAs($this->pengurus)->post(route('admin.kegiatan.store'), [
            'nama_progja' => 'Progja Pembanding',
            'deskripsi_progja' => 'Deskripsi pembanding.',
            'status_progja' => 'batal',
        ])->assertRedirect(route('admin.kegiatan'));

        $this->actingAs($this->pengurus)->patch(route('admin.kegiatan.update', $kegiatan), [
            'nama_progja' => 'Progja Pembanding',
            'deskripsi_progja' => 'Deskripsi diperbarui.',
            'status_progja' => 'selesai',
        ])->assertSessionHasErrors('nama_progja');

        $this->actingAs($this->pengurus)->delete(route('admin.kegiatan.destroy', $kegiatan), [
            'q' => 'Unik',
            'status' => 'berjalan',
            'page' => 2,
        ])->assertRedirect(route('admin.kegiatan', ['q' => 'Unik', 'status' => 'berjalan', 'page' => 2]));

        $this->assertDatabaseMissing('tb_program_kerja', ['id' => $kegiatan->id]);
    }

    public function test_form_kegiatan_mengisi_data_edit_dari_dataset_yang_benar(): void
    {
        $kegiatan = $this->buatKegiatan('Progja Edit', 'sedang_berjalan', 'Deskripsi edit.');

        $this->actingAs($this->pengurus)
            ->get(route('admin.kegiatan'))
            ->assertOk()
            ->assertSee('data-nama-progja="Progja Edit"', false)
            ->assertSee('data-deskripsi-progja="Deskripsi edit."', false)
            ->assertSee('data-status-progja="sedang_berjalan"', false)
            ->assertSee('data.namaProgja', false);
    }

    public function test_ekspor_csv_mengikuti_filter_status_dan_pencarian(): void
    {
        $this->buatKegiatan('Laporan Unik', 'sedang_berjalan', 'Deskripsi Unik');
        $this->buatKegiatan('Laporan Selesai', 'selesai', 'Deskripsi Unik');
        $this->buatKegiatan('Laporan Biasa', 'sedang_berjalan', 'Deskripsi biasa');

        $response = $this->actingAs($this->pengurus)
            ->get(route('admin.kegiatan.export.csv', ['status' => 'berjalan', 'q' => 'Unik']));

        $response->assertOk()->assertDownload();
        $isi = $response->streamedContent();
        $this->assertStringContainsString('Laporan Unik', $isi);
        $this->assertStringNotContainsString('Laporan Selesai', $isi);
        $this->assertStringNotContainsString('Laporan Biasa', $isi);
    }

    public function test_ekspor_pdf_mengikuti_filter_dan_memakai_template_mandiri(): void
    {
        $this->buatKegiatan('PDF Unik', 'terlaksana', 'Deskripsi Unik');
        $this->buatKegiatan('PDF Tersembunyi', 'batal', 'Deskripsi biasa');

        $response = $this->actingAs($this->pengurus)
            ->get(route('admin.kegiatan.export.pdf', ['status' => 'terlaksana', 'q' => 'Unik']));

        $response->assertOk()->assertDownload();
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $html = view('admin.kegiatan-pdf', [
            'kegiatans' => WorkProgram::all(),
            'statistik' => WorkProgramStatus::ringkasan(WorkProgram::query()),
            'statusFilter' => 'terlaksana',
            'search' => 'Unik',
            'generatedAt' => '28 Nov 2026, 10:00',
            'site' => app(SiteSettings::class),
        ])->render();

        $this->assertStringContainsString('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('Laporan Kegiatan OSIS /', $html);
        $this->assertStringContainsString('Batal', $html);
        $this->assertStringNotContainsString('layout.admin', $html);
        $this->assertStringNotContainsString('{{', $html);
    }

    public function test_beranda_publik_menampilkan_enam_kegiatan_terbaru_dan_memisahkan_status(): void
    {
        foreach (range(1, 9) as $nomor) {
            $this->buatKegiatan('Progja Publik '.($nomor + 1));
        }
        $this->buatKegiatan('Progja Publik Rencana', 'rencana');
        $this->buatKegiatan('Progja Publik Batal', 'batal');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Progja Publik 10')
            ->assertDontSee('Progja Publik 2')
            ->assertSee("activeFilter === 'rencana'", false)
            ->assertSee("activeFilter === 'batal'", false)
            ->assertDontSee("activeFilter === 'sedang_berjalan'", false);
    }

    public function test_role_terbatas_tidak_bisa_mengelola_atau_mengekspor_kegiatan(): void
    {
        $kegiatan = $this->buatKegiatan('Progja Terkunci');

        foreach (['anggota', 'bendahara'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->get(route('admin.kegiatan'))
                ->assertRedirect(route('admin.dashboard'));

            $this->actingAs($user)->post(route('admin.kegiatan.store'), [
                'nama_progja' => 'Progja Terlarang',
                'deskripsi_progja' => 'Deskripsi.',
                'status_progja' => 'rencana',
            ])->assertRedirect(route('admin.dashboard'));

            $this->actingAs($user)->patch(route('admin.kegiatan.update', $kegiatan), [
                'nama_progja' => 'Progja Terlarang',
                'deskripsi_progja' => 'Deskripsi.',
                'status_progja' => 'rencana',
            ])->assertRedirect(route('admin.dashboard'));

            $this->actingAs($user)->delete(route('admin.kegiatan.destroy', $kegiatan))
                ->assertRedirect(route('admin.dashboard'));

            foreach (['admin.kegiatan.export.csv', 'admin.kegiatan.export.pdf'] as $rute) {
                $this->actingAs($user)->get(route($rute))->assertRedirect(route('admin.dashboard'));
            }
        }

        $this->assertDatabaseHas('tb_program_kerja', ['id' => $kegiatan->id]);
        $this->assertDatabaseMissing('tb_program_kerja', ['nama_progja' => 'Progja Terlarang']);
    }

    private function buatKegiatan(string $nama, string $status = 'rencana', ?string $deskripsi = null): WorkProgram
    {
        return WorkProgram::create([
            'nama_progja' => $nama,
            'deskripsi_progja' => $deskripsi ?? 'Deskripsi '.$nama,
            'status_progja' => $status,
        ]);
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
