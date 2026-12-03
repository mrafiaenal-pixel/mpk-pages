<?php

namespace Tests\Feature;

use App\Models\Aspiration;
use App\Models\AspirationCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AspirasiManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $pengurus;

    public function test_halaman_menampilkan_kartu_ringkasan_lengkap(): void
    {
        foreach (['menunggu', 'proses', 'selesai', 'ditolak'] as $status) {
            $this->buatAspirasi("Aspirasi {$status}", $status, tanggapan: 'Sudah ditanggapi');
        }
        $this->buatAspirasi('Aspirasi tanpa tanggapan', 'menunggu');

        $response = $this->actingAs($this->pengurus)->get(route('admin.aspirasi'));

        $response->assertOk()
            ->assertSee('Total Aspirasi')
            ->assertSee('Menunggu')
            ->assertSee('Diproses')
            ->assertSee('Selesai')
            ->assertSee('Ditolak')
            ->assertSee('Belum Diberi Tanggapan')
            ->assertViewHas('statistik', function (array $statistik): bool {
                return $statistik['total'] === 5
                    && $statistik['menunggu'] === 2
                    && $statistik['proses'] === 1
                    && $statistik['selesai'] === 1
                    && $statistik['ditolak'] === 1
                    && $statistik['belum_ditangani'] === 1;
            });
    }

    public function test_filter_status_kategori_tanggal_dan_teks_berfungsi(): void
    {
        $this->buatAspirasi('Lampu ruang kelas rusak', 'menunggu', 'SARPRAS', '2026-10-01', 'Siswa Satu');
        $this->buatAspirasi('Kursi perpustakaan kurang', 'selesai', 'SARPRAS', '2026-11-10', 'Siswa Dua');
        $this->buatAspirasi('Koneksi wifi lambat', 'proses', 'TIK', '2026-11-20', 'Siswa Tiga');

        $response = $this->actingAs($this->pengurus)->get(route('admin.aspirasi', [
            'status' => 'menunggu',
            'kategori' => 'SARPRAS',
            'dari' => '2026-09-01',
            'sampai' => '2026-10-31',
            'q' => 'Lampu',
        ]));

        $response->assertOk()
            ->assertSee('name="sampai"', false)
            ->assertViewHas('aspirasis', function ($aspirasis): bool {
                return $aspirasis->total() === 1
                    && $aspirasis->first()->judul_aspirasi === 'Lampu ruang kelas rusak';
            });

        $this->actingAs($this->pengurus)->get(route('admin.aspirasi', ['q' => 'Siswa Tiga']))
            ->assertViewHas('aspirasis', fn ($aspirasis): bool => $aspirasis->total() === 1
                && $aspirasis->first()->judul_aspirasi === 'Koneksi wifi lambat');
    }

    public function test_daftar_aspirasi_dipaginasi_10_baris(): void
    {
        foreach (range(1, 12) as $nomor) {
            $this->buatAspirasi("Aspirasi nomor {$nomor}");
        }

        $this->actingAs($this->pengurus)->get(route('admin.aspirasi'))
            ->assertOk()
            ->assertViewHas('aspirasis', fn ($aspirasis): bool => $aspirasis->perPage() === 10
                && $aspirasis->total() === 12
                && $aspirasis->count() === 10);
    }

    public function test_tanggapan_kosong_dinormalisasi_dan_dihitung_belum_ditanggapi(): void
    {
        $aspirasi = $this->buatAspirasi('Aspirasi lama', 'menunggu', tanggapan: '');
        $aspirasi->forceFill(['tanggapan_mpk' => '   '])->save();

        $this->actingAs($this->pengurus)->get(route('admin.aspirasi'))
            ->assertViewHas('statistik', fn (array $statistik): bool => $statistik['belum_ditangani'] === 1);

        $this->actingAs($this->pengurus)->patch(route('admin.aspirasi.update', $aspirasi), [
            'status_aspirasi' => 'proses',
            'tanggapan_mpk' => '',
            'catatan_internal' => 'Sedang ditindaklanjuti.',
        ])->assertRedirect();

        $this->assertNull($aspirasi->fresh()->tanggapan_mpk);
        $this->assertSame('Sedang ditindaklanjuti.', $aspirasi->fresh()->catatan_internal);
        $this->assertSame($this->pengurus->id_users, $aspirasi->fresh()->id_users_penangan);
    }

    public function test_ekspor_csv_mengikuti_filter(): void
    {
        $this->buatAspirasi('Aspirasi terpilih', 'selesai');
        $this->buatAspirasi('Aspirasi tersaring', 'ditolak');

        $response = $this->actingAs($this->pengurus)
            ->get(route('admin.aspirasi.export', ['status' => 'selesai']));

        $response->assertOk()->assertDownload();
        $isi = $response->streamedContent();
        $this->assertStringContainsString('Aspirasi terpilih', $isi);
        $this->assertStringNotContainsString('Aspirasi tersaring', $isi);
    }

    public function test_ekspor_pdf_tersedia_dan_mengikuti_filter(): void
    {
        $this->buatAspirasi('Aspirasi PDF', 'selesai');
        $this->buatAspirasi('Aspirasi tersembunyi', 'ditolak');

        $this->actingAs($this->pengurus)->get(route('admin.aspirasi'))
            ->assertOk()
            ->assertSee('Export PDF');

        $response = $this->actingAs($this->pengurus)
            ->get(route('admin.aspirasi.export.pdf', ['status' => 'selesai']));

        $response->assertOk()->assertDownload();
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_anggota_tidak_bisa_mengubah_aspirasi(): void
    {
        $aspirasi = $this->buatAspirasi('Aspirasi siswa');
        $anggota = User::create([
            'username' => 'anggota_aspirasi',
            'email' => 'anggota@osis.id',
            'password' => Hash::make('password'),
            'role' => 'anggota',
        ]);

        $this->actingAs($anggota)->patch(route('admin.aspirasi.update', $aspirasi), [
            'status_aspirasi' => 'selesai',
        ])->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');
    }

    public function test_komc_dan_ketua_tidak_dapat_mengakses_atau_mengubah_aspirasi(): void
    {
        $aspirasi = $this->buatAspirasi('Aspirasi OSIS', jenis: 'osis');

        foreach (['komc', 'ketua'] as $role) {
            $user = User::create([
                'username' => "{$role}_user",
                'email' => "{$role}@osis.id",
                'password' => Hash::make('password'),
                'role' => $role,
            ]);

            $this->actingAs($user)->get(route('admin.aspirasi'))
                ->assertRedirect(route('admin.dashboard'));

            $this->actingAs($user)->patch(route('admin.aspirasi.update', $aspirasi), [
                'status_aspirasi' => 'selesai',
            ])->assertRedirect(route('admin.dashboard'));
        }
    }

    public function test_komb_hanya_melihat_dan_mengelola_aspirasi_osis(): void
    {
        $aspirasiOsis = $this->buatAspirasi('Aspirasi Khusus OSIS', jenis: 'osis');
        $aspirasiSekolah = $this->buatAspirasi('Aspirasi Khusus Sekolah', jenis: 'sekolah');

        $this->actingAs($this->pengurus)->get(route('admin.aspirasi'))
            ->assertOk()
            ->assertSee('Aspirasi Khusus OSIS')
            ->assertDontSee('Aspirasi Khusus Sekolah');

        $this->actingAs($this->pengurus)->patch(route('admin.aspirasi.update', $aspirasiOsis), [
            'status_aspirasi' => 'proses',
            'tanggapan_mpk' => 'Diproses Komisi B',
        ])->assertRedirect();

        $this->assertSame('proses', $aspirasiOsis->fresh()->status_aspirasi);

        $this->actingAs($this->pengurus)->patch(route('admin.aspirasi.update', $aspirasiSekolah), [
            'status_aspirasi' => 'proses',
        ])->assertForbidden();
    }

    public function test_guru_hanya_melihat_dan_mengelola_aspirasi_sekolah(): void
    {
        $aspirasiOsis = $this->buatAspirasi('Aspirasi Khusus OSIS', jenis: 'osis');
        $aspirasiSekolah = $this->buatAspirasi('Aspirasi Khusus Sekolah', jenis: 'sekolah');

        $guru = User::create([
            'username' => 'guru_aspirasi',
            'email' => 'guru@osis.id',
            'password' => Hash::make('password'),
            'role' => 'guru',
        ]);

        $this->actingAs($guru)->get(route('admin.aspirasi'))
            ->assertOk()
            ->assertSee('Aspirasi Khusus Sekolah')
            ->assertDontSee('Aspirasi Khusus OSIS');

        $this->actingAs($guru)->patch(route('admin.aspirasi.update', $aspirasiSekolah), [
            'status_aspirasi' => 'selesai',
            'tanggapan_mpk' => 'Ditindaklanjuti oleh Guru',
        ])->assertRedirect();

        $this->assertSame('selesai', $aspirasiSekolah->fresh()->status_aspirasi);

        $this->actingAs($guru)->patch(route('admin.aspirasi.update', $aspirasiOsis), [
            'status_aspirasi' => 'selesai',
        ])->assertForbidden();
    }

    public function test_admin_dapat_melihat_dan_memfilter_semua_jenis_aspirasi(): void
    {
        $this->buatAspirasi('Aspirasi Khusus Untuk OSIS', jenis: 'osis');
        $this->buatAspirasi('Aspirasi Khusus Untuk Sekolah', jenis: 'sekolah');

        $admin = User::create([
            'username' => 'admin_aspirasi',
            'email' => 'admin_asp@osis.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->get(route('admin.aspirasi'))
            ->assertOk()
            ->assertSee('Aspirasi Khusus Untuk OSIS')
            ->assertSee('Aspirasi Khusus Untuk Sekolah');

        $this->actingAs($admin)->get(route('admin.aspirasi', ['jenis' => 'sekolah']))
            ->assertOk()
            ->assertSee('Aspirasi Khusus Untuk Sekolah')
            ->assertDontSee('Aspirasi Khusus Untuk OSIS');
    }

    protected function setUp(): void
    {
        parent::setUp();

        AspirationCategory::create([
            'kode_kategori' => 'SARPRAS',
            'nama_kategori' => 'Sarana & Prasarana Sekolah',
        ]);
        AspirationCategory::create([
            'kode_kategori' => 'TIK',
            'nama_kategori' => 'Tekologi Informasi',
        ]);

        $this->pengurus = User::create([
            'username' => 'komb_aspirasi',
            'email' => 'komb@osis.id',
            'password' => Hash::make('password'),
            'role' => 'komb',
        ]);
    }

    private function buatAspirasi(
        string $judul,
        string $status = 'menunggu',
        string $kategori = 'SARPRAS',
        string $tanggal = '2026-11-01',
        string $pengirim = 'Siswa MPK',
        ?string $tanggapan = null,
        string $jenis = 'osis',
    ): Aspiration {
        $aspirasi = Aspiration::create([
            'nama_pengirim' => $pengirim,
            'judul_aspirasi' => $judul,
            'deskripsi_aspirasi' => 'Deskripsi '.$judul,
            'status_aspirasi' => $status,
            'kode_kategori' => $kategori,
            'jenis_aspirasi' => $jenis,
            'tanggapan_mpk' => $tanggapan,
        ]);

        $aspirasi->forceFill(['created_at' => $tanggal.' 08:00:00'])->save();

        return $aspirasi;
    }
}
