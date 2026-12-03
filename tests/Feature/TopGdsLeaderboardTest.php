<?php

namespace Tests\Feature;

use App\Models\AspekPenilaian;
use App\Models\Assesment;
use App\Models\Division;
use App\Models\DivisionMember;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TopGdsLeaderboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_landing_page_dan_halaman_top_gds_menampilkan_top_3_terverifikasi_guru_minggu_ini(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 10, 0, 0));

        $divisi = Division::create(['nama_sekbid' => 'Sekbid 1: Ketaqwaan']);
        $penilai = $this->makeUser('komc', 'penilai_komc');
        $guru = $this->makeUser('guru', 'guru_verifikator');
        $adminNonGuru = $this->makeUser('admin', 'admin_biasa');

        $m1 = DivisionMember::create(['id_sekbid' => $divisi->id, 'nama_anggota' => 'Andi Paling Rajin']);
        $m2 = DivisionMember::create(['id_sekbid' => $divisi->id, 'nama_anggota' => 'Budi Rajin Kedua']);
        $m3 = DivisionMember::create(['id_sekbid' => $divisi->id, 'nama_anggota' => 'Citra Rajin Ketiga']);
        $m4 = DivisionMember::create(['id_sekbid' => $divisi->id, 'nama_anggota' => 'Dodi Peringkat Empat']);
        $mBelumValidasi = DivisionMember::create(['id_sekbid' => $divisi->id, 'nama_anggota' => 'Eka Belum Validasi']);
        $mAdminOnly = DivisionMember::create(['id_sekbid' => $divisi->id, 'nama_anggota' => 'Fajar Validasi NonGuru']);

        // m1: 2x hadir (200 poin) - diverifikasi guru minggu ini
        $this->buatPenilaianGds($m1, $penilai, $guru, 'hadir', now(), Assesment::VALIDASI_DISETUJUI);
        $this->buatPenilaianGds($m1, $penilai, $guru, 'hadir', now()->subDay(), Assesment::VALIDASI_DISETUJUI);

        // m2: 1x hadir + 1x telat 1x (185 poin) - diverifikasi guru minggu ini
        $this->buatPenilaianGds($m2, $penilai, $guru, 'hadir', now(), Assesment::VALIDASI_DISETUJUI);
        $this->buatPenilaianGds($m2, $penilai, $guru, 'telat 1x', now()->subDay(), Assesment::VALIDASI_DISETUJUI);

        // m3: 1x hadir (100 poin) - diverifikasi guru minggu ini
        $this->buatPenilaianGds($m3, $penilai, $guru, 'hadir', now(), Assesment::VALIDASI_DISETUJUI);

        // m4: 1x telat 1x (85 poin) - diverifikasi guru minggu ini (terlempar dari Top 3)
        $this->buatPenilaianGds($m4, $penilai, $guru, 'telat 1x', now(), Assesment::VALIDASI_DISETUJUI);

        // Belum divalidasi (menunggu) -> tidak masuk
        $this->buatPenilaianGds($mBelumValidasi, $penilai, null, 'hadir', now(), Assesment::VALIDASI_MENUNGGU);

        // Divalidasi bukan guru -> tidak masuk
        $this->buatPenilaianGds($mAdminOnly, $penilai, $adminNonGuru, 'hadir', now(), Assesment::VALIDASI_DISETUJUI);

        // Minggu lalu (harus otomatis tidak dihitung minggu ini)
        $this->buatPenilaianGds($m4, $penilai, $guru, 'hadir', now()->subWeek(), Assesment::VALIDASI_DISETUJUI);
        $this->buatPenilaianGds($m4, $penilai, $guru, 'hadir', now()->subWeek(), Assesment::VALIDASI_DISETUJUI);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Top 3 Orang')
            ->assertViewHas('topGds', function (array $topGds): bool {
                $names = $topGds['items']->pluck('nama_anggota')->all();

                return $names === [
                    'Andi Paling Rajin',
                    'Budi Rajin Kedua',
                    'Citra Rajin Ketiga',
                ];
            });

        // Simulasi pergantian minggu otomatis: minggu depan daftar minggu ini otomatis bersih
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 10, 0, 0));

        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('topGds', fn (array $topGds): bool => $topGds['items']->isEmpty())
            ->assertSee('Belum ada data keaktifan GDS yang diverifikasi oleh Guru pada minggu ini.');
    }

    private function buatPenilaianGds(
        DivisionMember $member,
        User $penilai,
        ?User $validator,
        string $keaktifanGds,
        Carbon $tanggal,
        string $statusValidasi,
    ): void {
        $aspek = AspekPenilaian::create([
            'keaktifan_gds' => $keaktifanGds,
            'piket_ro' => 'hadir',
            'kekompakan' => 'ramai aktif',
            'komunikasi' => 'baik responsif',
            'kehadiran_rapat' => 'tepat waktu',
            'kegiatan_progja' => 'sesuai job',
            'inisiatif_bantuan' => false,
            'tanggal_penilaian' => $tanggal,
        ]);
        $aspek->refreshSkor();

        Assesment::create([
            'id_anggota_sekbid' => $member->id,
            'id_users' => $penilai->id_users,
            'id_aspek_penilaian' => $aspek->id,
            'status_validasi' => $statusValidasi,
            'id_users_validator' => $validator?->id_users,
            'validated_at' => $validator ? $tanggal : null,
        ]);
    }

    private function makeUser(string $role, string $username): User
    {
        return User::create([
            'username' => $username,
            'email' => "{$username}@osis.id",
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }
}
