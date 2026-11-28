<?php

namespace Tests\Feature;

use App\Models\AspekPenilaian;
use App\Models\Aspiration;
use App\Models\AspirationCategory;
use App\Models\Assesment;
use App\Models\Division;
use App\Models\DivisionMember;
use App\Models\User;
use App\Models\WorkProgram;
use App\Services\PenilaiSkor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        AspirationCategory::create([
            'kode_kategori' => 'UMUM',
            'nama_kategori' => 'Aspirasi Umum',
        ]);
    }

    public function test_dashboard_menampilkan_total_dan_persentase_program_kerja(): void
    {
        $divisiSatu = Division::create(['nama_sekbid' => 'Sekbid Satu']);
        $divisiDua = Division::create(['nama_sekbid' => 'Sekbid Dua']);

        foreach (range(1, 3) as $nomor) {
            DivisionMember::create([
                'id_sekbid' => $nomor === 3 ? $divisiDua->id : $divisiSatu->id,
                'nama_anggota' => "Anggota {$nomor}",
            ]);
        }

        Aspiration::create([
            'nama_pengirim' => 'Siswa Satu',
            'judul_aspirasi' => 'Perbaikan fasilitas',
            'deskripsi_aspirasi' => 'Mohon perbaikan fasilitas kelas.',
            'status_aspirasi' => 'menunggu',
            'kode_kategori' => 'UMUM',
        ]);

        WorkProgram::create(['nama_progja' => 'Progja Selesai', 'deskripsi_progja' => 'Selesai.', 'status_progja' => 'selesai']);
        WorkProgram::create(['nama_progja' => 'Progja Terlaksana', 'deskripsi_progja' => 'Terlaksana.', 'status_progja' => 'terlaksana']);
        WorkProgram::create(['nama_progja' => 'Progja Rencana', 'deskripsi_progja' => 'Rencana.', 'status_progja' => 'rencana']);

        $this->actingAs($this->userWithRole('ketua'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSekbid', 2)
            ->assertViewHas('totalAnggota', 3)
            ->assertViewHas('totalAspirasi', 1)
            ->assertViewHas('aspirasiMenunggu', 1)
            ->assertViewHas('aspirasiProses', 0)
            ->assertViewHas('aspirasiSelesai', 0)
            ->assertViewHas('totalProgja', 3)
            ->assertViewHas('persentaseProgja', 67)
            ->assertSee('67%')
            ->assertSee('3 Program Kerja');
    }

    public function test_dashboard_menampilkan_rekap_aspek_sekbid_dan_aspirasi_terbaru(): void
    {
        $ketua = $this->userWithRole('ketua');
        $divisi = Division::create(['nama_sekbid' => 'Sekbid Karya']);
        $penilaian = $this->buatPenilaian($divisi->id, 'Anggota Karya', $ketua);

        Aspiration::create([
            'nama_pengirim' => 'Siswa Karya',
            'judul_aspirasi' => 'Aspirasi Karya Terbaru',
            'deskripsi_aspirasi' => 'Aspirasi untuk ditindaklanjuti.',
            'status_aspirasi' => 'proses',
            'kode_kategori' => 'UMUM',
        ]);

        $this->actingAs($ketua)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalPenilaian', 1)
            ->assertViewHas('rataNilai', fn (float $nilai): bool => $nilai > 0)
            ->assertViewHas('rekapSekbid', function ($rekap): bool {
                return $rekap->count() === 1
                    && $rekap->first()['nama'] === 'Sekbid Karya'
                    && $rekap->first()['jumlah'] === 1;
            })
            ->assertViewHas('rekapAspek', fn ($rekap): bool => $rekap->count() === count(PenilaiSkor::aspekKeys()))
            ->assertViewHas('trenBulanan', fn ($tren): bool => $tren->count() === 6)
            ->assertViewHas('recentPenilaian', fn ($rows): bool => $rows->count() === 1)
            ->assertViewHas('recentAspirasi', fn ($rows): bool => $rows->count() === 1)
            ->assertSee('Sekbid Karya')
            ->assertSee('Aspirasi Karya Terbaru')
            ->assertSee('Komunikasi & Koordinasi')
            ->assertSee('Pelaksanaan Progja');
    }

    public function test_total_sekbid_dan_anggota_dibatasi_pada_divisi_penilai(): void
    {
        $divisiDalam = Division::create(['nama_sekbid' => 'Sekbid Dalam Unik']);
        $divisiLuar = Division::create(['nama_sekbid' => 'Sekbid Luar Unik']);

        $anggotaDalam = DivisionMember::create([
            'id_sekbid' => $divisiDalam->id,
            'nama_anggota' => 'Anggota Dalam Unik',
        ]);
        $anggotaLuar = DivisionMember::create([
            'id_sekbid' => $divisiLuar->id,
            'nama_anggota' => 'Anggota Luar Unik',
        ]);

        $penilai = $this->userWithRole('komb');
        $penilai->sekbids()->sync([$divisiDalam->id]);
        $penilai->refresh();

        $pembuatPenilaian = $this->userWithRole('ketua');
        $this->buatPenilaian($divisiDalam->id, 'Anggota Dalam Unik', $pembuatPenilaian, $anggotaDalam);
        $this->buatPenilaian($divisiLuar->id, 'Anggota Luar Unik', $pembuatPenilaian, $anggotaLuar);

        $this->actingAs($penilai)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSekbid', 1)
            ->assertViewHas('totalAnggota', 1)
            ->assertSee('Sekbid Dalam Unik')
            ->assertDontSee('Sekbid Luar Unik')
            ->assertSee('Anggota Dalam Unik')
            ->assertDontSee('Anggota Luar Unik');
    }

    public function test_dashboard_tidak_menampilkan_data_terbatas_untuk_anggota(): void
    {
        $divisi = Division::create(['nama_sekbid' => 'Sekbid Rahasia']);
        $penilai = $this->userWithRole('ketua');
        $this->buatPenilaian($divisi->id, 'Anggota Rahasia', $penilai);

        Aspiration::create([
            'nama_pengirim' => 'Siswa Rahasia',
            'judul_aspirasi' => 'Aspirasi Rahasia',
            'deskripsi_aspirasi' => 'Tidak boleh terlihat.',
            'status_aspirasi' => 'menunggu',
            'kode_kategori' => 'UMUM',
        ]);
        WorkProgram::create(['nama_progja' => 'Kegiatan Rahasia', 'deskripsi_progja' => 'Tidak boleh terlihat.', 'status_progja' => 'rencana']);

        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('bisaLihatAspirasi', false)
            ->assertViewHas('bisaLihatKegiatan', false)
            ->assertViewHas('bisaLihatPenilaian', false)
            ->assertViewHas('totalAspirasi', 0)
            ->assertViewHas('totalProgja', 0)
            ->assertViewHas('totalPenilaian', 0)
            ->assertDontSee('Aspirasi Rahasia')
            ->assertDontSee('Kegiatan Rahasia')
            ->assertDontSee('Anggota Rahasia')
            ->assertDontSee('Indeks Kinerja')
            ->assertDontSee('Rekap Nilai per Sekbid')
            ->assertDontSee('Tren Penilaian Kinerja');
    }

    public function test_donat_aspirasi_menghitung_status_selain_tiga_status_utama(): void
    {
        Aspiration::create([
            'nama_pengirim' => 'Siswa Satu',
            'judul_aspirasi' => 'Aspirasi Menunggu',
            'deskripsi_aspirasi' => 'Menunggu tinjauan.',
            'status_aspirasi' => 'menunggu',
            'kode_kategori' => 'UMUM',
        ]);
        Aspiration::create([
            'nama_pengirim' => 'Siswa Dua',
            'judul_aspirasi' => 'Aspirasi Ditolak',
            'deskripsi_aspirasi' => 'Sudah ditolak.',
            'status_aspirasi' => 'ditolak',
            'kode_kategori' => 'UMUM',
        ]);

        $this->actingAs($this->userWithRole('ketua'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalAspirasi', 2)
            ->assertViewHas('aspirasiMenunggu', 1)
            ->assertViewHas('aspirasiLainnya', 1);
    }

    public function test_pencarian_global_menampilkan_keempat_kelompok_hasil(): void
    {
        $divisi = Division::create(['nama_sekbid' => 'Sekbid Unik']);
        DivisionMember::create([
            'id_sekbid' => $divisi->id,
            'nama_anggota' => 'Anggota Unik',
        ]);
        Aspiration::create([
            'nama_pengirim' => 'Siswa Unik',
            'judul_aspirasi' => 'Aspirasi Unik',
            'deskripsi_aspirasi' => 'Deskripsi unik.',
            'status_aspirasi' => 'menunggu',
            'kode_kategori' => 'UMUM',
        ]);
        WorkProgram::create([
            'nama_progja' => 'Kegiatan Unik',
            'deskripsi_progja' => 'Deskripsi unik.',
            'status_progja' => 'rencana',
        ]);

        $this->actingAs($this->userWithRole('ketua'))
            ->get(route('admin.search', ['q' => 'Unik']))
            ->assertOk()
            ->assertViewHas('sekbids', fn ($rows): bool => $rows->count() === 1)
            ->assertViewHas('anggotas', fn ($rows): bool => $rows->count() === 1)
            ->assertViewHas('aspirasis', fn ($rows): bool => $rows->count() === 1)
            ->assertViewHas('progjas', fn ($rows): bool => $rows->count() === 1)
            ->assertSee('Sekbid Unik')
            ->assertSee('Anggota Unik')
            ->assertSee('Aspirasi Unik')
            ->assertSee('Kegiatan Unik');
    }

    public function test_pencarian_global_membatasi_hasil_maksimal_sepuluh_per_kelompok(): void
    {
        $divisi = Division::create(['nama_sekbid' => 'Sekbid Limited']);

        foreach (range(1, 11) as $nomor) {
            Division::create(['nama_sekbid' => "Sekbid Limited {$nomor}"]);
            DivisionMember::create([
                'id_sekbid' => $divisi->id,
                'nama_anggota' => "Anggota Limited {$nomor}",
            ]);
            Aspiration::create([
                'nama_pengirim' => "Siswa {$nomor}",
                'judul_aspirasi' => "Aspirasi Limited {$nomor}",
                'deskripsi_aspirasi' => 'Deskripsi limited.',
                'status_aspirasi' => 'menunggu',
                'kode_kategori' => 'UMUM',
            ]);
            WorkProgram::create([
                'nama_progja' => "Kegiatan Limited {$nomor}",
                'deskripsi_progja' => 'Deskripsi limited.',
                'status_progja' => 'rencana',
            ]);
        }

        $this->actingAs($this->userWithRole('ketua'))
            ->get(route('admin.search', ['q' => 'Limited']))
            ->assertOk()
            ->assertViewHas('sekbids', fn ($rows): bool => $rows->count() === 10)
            ->assertViewHas('anggotas', fn ($rows): bool => $rows->count() === 10)
            ->assertViewHas('aspirasis', fn ($rows): bool => $rows->count() === 10)
            ->assertViewHas('progjas', fn ($rows): bool => $rows->count() === 10);
    }

    public function test_pencarian_global_mengikuti_cakupan_divisi_penilai(): void
    {
        $divisiDalam = Division::create(['nama_sekbid' => 'Sekbid Dalam Unik']);
        $divisiLuar = Division::create(['nama_sekbid' => 'Sekbid Luar Unik']);

        DivisionMember::create([
            'id_sekbid' => $divisiDalam->id,
            'nama_anggota' => 'Anggota Dalam Unik',
        ]);
        DivisionMember::create([
            'id_sekbid' => $divisiLuar->id,
            'nama_anggota' => 'Anggota Luar Unik',
        ]);

        $penilai = $this->userWithRole('komb');
        $penilai->sekbids()->sync([$divisiDalam->id]);
        $penilai->refresh();

        $this->actingAs($penilai)
            ->get(route('admin.search', ['q' => 'Unik']))
            ->assertOk()
            ->assertViewHas('sekbids', fn ($rows): bool => $rows->count() === 1)
            ->assertViewHas('anggotas', fn ($rows): bool => $rows->count() === 1)
            ->assertSee('Sekbid Dalam Unik')
            ->assertSee('Anggota Dalam Unik')
            ->assertDontSee('Sekbid Luar Unik')
            ->assertDontSee('Anggota Luar Unik');
    }

    public function test_pencarian_global_menyembunyikan_grup_aspirasi_dan_kegiatan_dari_role_terbatas(): void
    {
        $divisi = Division::create(['nama_sekbid' => 'Sekbid Terbatas']);
        DivisionMember::create([
            'id_sekbid' => $divisi->id,
            'nama_anggota' => 'Anggota Terbatas',
        ]);
        Aspiration::create([
            'nama_pengirim' => 'Siswa Terbatas',
            'judul_aspirasi' => 'Aspirasi Terbatas',
            'deskripsi_aspirasi' => 'Tidak boleh terlihat.',
            'status_aspirasi' => 'menunggu',
            'kode_kategori' => 'UMUM',
        ]);
        WorkProgram::create([
            'nama_progja' => 'Kegiatan Terbatas',
            'deskripsi_progja' => 'Tidak boleh terlihat.',
            'status_progja' => 'rencana',
        ]);

        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('admin.search', ['q' => 'Terbatas']))
            ->assertOk()
            ->assertViewHas('sekbids', fn ($rows): bool => $rows->isEmpty())
            ->assertViewHas('anggotas', fn ($rows): bool => $rows->isEmpty())
            ->assertViewHas('aspirasis', fn ($rows): bool => $rows->isEmpty())
            ->assertViewHas('progjas', fn ($rows): bool => $rows->isEmpty())
            ->assertDontSee('Sekbid Terbatas')
            ->assertDontSee('Anggota Terbatas')
            ->assertDontSee('Aspirasi Terbatas')
            ->assertDontSee('Kegiatan Terbatas');
    }

    public function test_detail_pencarian_menggunakan_nested_where_yang_aman(): void
    {
        Aspiration::create([
            'nama_pengirim' => 'Siswa Berbeda',
            'judul_aspirasi' => 'Judul Biasa',
            'deskripsi_aspirasi' => 'Deskripsi KataKunciKu.',
            'status_aspirasi' => 'menunggu',
            'kode_kategori' => 'UMUM',
        ]);

        $this->actingAs($this->userWithRole('ketua'))
            ->get(route('admin.search', ['q' => 'KataKunciKu']))
            ->assertOk()
            ->assertViewHas('aspirasis', fn ($rows): bool => $rows->count() === 1);
    }

    private function buatPenilaian(int $divisiId, string $namaAnggota, User $penilai, ?DivisionMember $anggota = null): Assesment
    {
        $anggota ??= DivisionMember::create([
            'id_sekbid' => $divisiId,
            'nama_anggota' => $namaAnggota,
        ]);

        $aspek = AspekPenilaian::create([
            'keaktifan_gds' => 'hadir',
            'piket_ro' => 'hadir',
            'kekompakan' => 'ramai aktif',
            'komunikasi' => 'baik responsif',
            'kehadiran_rapat' => 'tepat waktu',
            'kegiatan_progja' => 'sesuai job',
            'inisiatif_bantuan' => false,
            'tanggal_penilaian' => now(),
        ]);

        $aspek->refreshSkor();

        return Assesment::create([
            'id_anggota_sekbid' => $anggota->id,
            'id_users' => $penilai->id_users,
            'id_aspek_penilaian' => $aspek->id,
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
