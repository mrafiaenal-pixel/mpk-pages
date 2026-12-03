<?php

namespace Tests\Feature;

use App\Models\AspekPenilaian;
use App\Models\Assesment;
use App\Models\Division;
use App\Models\DivisionMember;
use App\Models\User;
use App\Models\ValidasiSekbid;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenilaianValidasiTest extends TestCase
{
    use RefreshDatabase;

    private Division $divisi;

    private Division $divisiLain;

    private Assesment $penilaianBulanIni;

    private Assesment $penilaianBulanLalu;

    private Assesment $penilaianDivisiLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->divisi = Division::create(['nama_sekbid' => 'Sekbid 1: Ketaqwaan']);
        $this->divisiLain = Division::create(['nama_sekbid' => 'Sekbid 2: Kreativitas']);

        $anggota = DivisionMember::create([
            'id_sekbid' => $this->divisi->id,
            'nama_anggota' => 'Siti Aminah',
        ]);
        $anggotaLain = DivisionMember::create([
            'id_sekbid' => $this->divisiLain->id,
            'nama_anggota' => 'Budi Santoso',
        ]);

        $penilai = $this->userWithRole('komc');

        $this->penilaianBulanIni = $this->buatPenilaian($anggota, $penilai, Carbon::create(2026, 12, 2, 9, 0));
        $this->penilaianBulanLalu = $this->buatPenilaian($anggota, $penilai, Carbon::create(2026, 11, 15, 9, 0));
        $this->penilaianDivisiLain = $this->buatPenilaian($anggotaLain, $penilai, Carbon::create(2026, 12, 2, 9, 0));
    }

    public function test_guru_dapat_memvalidasi_per_sekbid_sekali_sebulan(): void
    {
        $guru = $this->userWithRole('guru');

        $this->actingAs($guru)->get(route('admin.penilaian'))
            ->assertOk()
            ->assertSee('Validasi Sekbid');

        // Validasi pertama untuk Sekbid 1 pada 2026-12 berhasil
        $this->actingAs($guru)->post(route('admin.penilaian.validasi-sekbid'), [
            'id_sekbid' => $this->divisi->id,
            'periode_bulan' => '2026-12',
            'status_validasi' => Assesment::VALIDASI_DISETUJUI,
            'catatan_validasi' => 'Sekbid 1 disetujui bulan Desember.',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tb_validasi_sekbid', [
            'id_sekbid' => $this->divisi->id,
            'periode_bulan' => '2026-12',
            'status_validasi' => Assesment::VALIDASI_DISETUJUI,
            'id_users_validator' => $guru->id_users,
        ]);

        // Penilaian di Sekbid 1 bulan 2026-12 ikut tervalidasi, sedangkan bulan lalu & sekbid lain tetap menunggu
        $this->assertSame(Assesment::VALIDASI_DISETUJUI, $this->penilaianBulanIni->fresh()->status_validasi);
        $this->assertSame(Assesment::VALIDASI_MENUNGGU, $this->penilaianBulanLalu->fresh()->status_validasi);
        $this->assertSame(Assesment::VALIDASI_MENUNGGU, $this->penilaianDivisiLain->fresh()->status_validasi);

        // Validasi kedua untuk sekbid & bulan yang sama ditolak (hanya boleh sekali sebulan)
        $this->actingAs($guru)->post(route('admin.penilaian.validasi-sekbid'), [
            'id_sekbid' => $this->divisi->id,
            'periode_bulan' => '2026-12',
            'status_validasi' => Assesment::VALIDASI_DITOLAK,
        ])->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, ValidasiSekbid::where('id_sekbid', $this->divisi->id)->where('periode_bulan', '2026-12')->count());

        // Bulan berbeda (2026-11) tetap bisa divalidasi
        $this->actingAs($guru)->post(route('admin.penilaian.validasi-sekbid'), [
            'id_sekbid' => $this->divisi->id,
            'periode_bulan' => '2026-11',
            'status_validasi' => Assesment::VALIDASI_DITOLAK,
            'catatan_validasi' => 'Catatan November.',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Assesment::VALIDASI_DITOLAK, $this->penilaianBulanLalu->fresh()->status_validasi);
    }

    public function test_role_selain_guru_dan_admin_tidak_dapat_memvalidasi_sekbid(): void
    {
        foreach (['komc', 'ketua', 'komb', 'koma', 'anggota', 'bendahara'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->post(route('admin.penilaian.validasi-sekbid'), [
                'id_sekbid' => $this->divisi->id,
                'periode_bulan' => '2026-12',
                'status_validasi' => Assesment::VALIDASI_DISETUJUI,
            ])->assertForbidden();
        }
    }

    public function test_guru_dengan_penugasan_divisi_tidak_dapat_memvalidasi_sekbid_lain(): void
    {
        $guru = $this->userWithRole('guru');
        $guru->sekbids()->sync([$this->divisiLain->id]);

        $this->actingAs($guru)->post(route('admin.penilaian.validasi-sekbid'), [
            'id_sekbid' => $this->divisi->id,
            'periode_bulan' => '2026-12',
            'status_validasi' => Assesment::VALIDASI_DISETUJUI,
        ])->assertForbidden();
    }

    public function test_guru_dapat_memvalidasi_semua_sekbid_sekaligus_dalam_sebulan(): void
    {
        $guru = $this->userWithRole('guru');

        $this->actingAs($guru)->post(route('admin.penilaian.validasi-semua-sekbid'), [
            'periode_bulan' => '2026-12',
            'status_validasi' => Assesment::VALIDASI_DISETUJUI,
            'catatan_validasi' => 'Validasi serentak Desember.',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tb_validasi_sekbid', [
            'id_sekbid' => $this->divisi->id,
            'periode_bulan' => '2026-12',
            'status_validasi' => Assesment::VALIDASI_DISETUJUI,
        ]);
        $this->assertDatabaseHas('tb_validasi_sekbid', [
            'id_sekbid' => $this->divisiLain->id,
            'periode_bulan' => '2026-12',
            'status_validasi' => Assesment::VALIDASI_DISETUJUI,
        ]);

        $this->assertSame(Assesment::VALIDASI_DISETUJUI, $this->penilaianBulanIni->fresh()->status_validasi);
        $this->assertSame(Assesment::VALIDASI_DISETUJUI, $this->penilaianDivisiLain->fresh()->status_validasi);
        $this->assertSame(Assesment::VALIDASI_MENUNGGU, $this->penilaianBulanLalu->fresh()->status_validasi);

        // Jika semua sekbid sudah divalidasi pada bulan tersebut, validasi ulang ditolak
        $this->actingAs($guru)->post(route('admin.penilaian.validasi-semua-sekbid'), [
            'periode_bulan' => '2026-12',
            'status_validasi' => Assesment::VALIDASI_DITOLAK,
        ])->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_role_selain_guru_dan_admin_tidak_dapat_memvalidasi_semua_sekbid(): void
    {
        $komc = $this->userWithRole('komc');

        $this->actingAs($komc)->post(route('admin.penilaian.validasi-semua-sekbid'), [
            'periode_bulan' => '2026-12',
            'status_validasi' => Assesment::VALIDASI_DISETUJUI,
        ])->assertForbidden();
    }

    private function buatPenilaian(DivisionMember $member, User $penilai, Carbon $tanggal): Assesment
    {
        $aspek = AspekPenilaian::create([
            'keaktifan_gds' => 'hadir',
            'piket_ro' => 'hadir',
            'kekompakan' => 'ramai aktif',
            'komunikasi' => 'baik responsif',
            'kehadiran_rapat' => 'tepat waktu',
            'kegiatan_progja' => 'sesuai job',
            'inisiatif_bantuan' => true,
            'tanggal_penilaian' => $tanggal,
        ]);
        $aspek->refreshSkor();

        return Assesment::create([
            'id_anggota_sekbid' => $member->id,
            'id_users' => $penilai->id_users,
            'id_aspek_penilaian' => $aspek->id,
        ]);
    }

    private function userWithRole(string $role): User
    {
        return User::create([
            'username' => "{$role}_".uniqid(),
            'email' => "{$role}_".uniqid().'@osis.id',
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }
}
