<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\DivisionMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SekbidPenugasanTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_sekbid_menampilkan_penilai_dari_tabel_pivot(): void
    {
        $divisi = Division::create(['nama_sekbid' => 'Sekbid 1: Ketaqwaan']);
        $ketua = $this->buatUser('ketua_pengurus', 'ketua');
        $penilai = $this->buatUser('penilai_pivot', 'komc');
        $penilai->sekbids()->attach($divisi);

        $this->actingAs($ketua)->get(route('admin.sekbid'))
            ->assertOk()
            ->assertSee('penilai_pivot');
    }

    public function test_pengurus_tanpa_penugasan_dapat_mengosongkan_penugasan_pivot(): void
    {
        $divisi = Division::create(['nama_sekbid' => 'Sekbid 2: Kreativitas']);
        $ketua = $this->buatUser('ketua_pengurus', 'ketua');
        $penilai = $this->buatUser('penilai_lama', 'komb');
        $penilai->sekbids()->attach($divisi);

        $this->actingAs($ketua)
            ->from(route('admin.sekbid'))
            ->patch(route('admin.sekbid.penugasan', $divisi), ['id_users' => ''])
            ->assertRedirect(route('admin.sekbid'));

        $this->assertDatabaseMissing('tb_user_sekbid', [
            'id_users' => $penilai->id_users,
            'id_sekbid' => $divisi->id,
        ]);
        $this->assertFalse($penilai->fresh()->isDivisionScoped());
    }

    public function test_penugasan_dapat_memindahkan_penilai_yang_tersimpan_di_pivot(): void
    {
        $divisiLama = Division::create(['nama_sekbid' => 'Sekbid 3: Olahraga']);
        $divisiBaru = Division::create(['nama_sekbid' => 'Sekbid 4: Seni']);
        $ketua = $this->buatUser('ketua_pengurus', 'ketua');
        $penilai = $this->buatUser('penilai_pindah', 'guru');
        $penilai->sekbids()->attach($divisiLama);

        $this->actingAs($ketua)
            ->from(route('admin.sekbid'))
            ->patch(route('admin.sekbid.penugasan', $divisiBaru), ['id_users' => $penilai->id_users])
            ->assertRedirect(route('admin.sekbid'));

        $penilai->refresh();
        $this->assertSame($divisiBaru->id, $penilai->id_sekbid);
        $this->assertSame([$divisiBaru->id], $penilai->accessibleDivisionIds());
        $this->assertDatabaseMissing('tb_user_sekbid', [
            'id_users' => $penilai->id_users,
            'id_sekbid' => $divisiLama->id,
        ]);
    }

    public function test_anggota_tidak_dapat_menetapkan_penanggung_jawab(): void
    {
        $divisi = Division::create(['nama_sekbid' => 'Sekbid 5: TIK']);
        $anggota = $this->buatUser('anggota_biasa', 'anggota');
        $penilai = $this->buatUser('penilai_target', 'komc');

        $this->actingAs($anggota)
            ->from(route('admin.sekbid'))
            ->patch(route('admin.sekbid.penugasan', $divisi), ['id_users' => $penilai->id_users])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->assertFalse($penilai->fresh()->isDivisionScoped());

        $this->actingAs($anggota)->get(route('admin.sekbid'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');
    }

    public function test_pengurus_hanya_dapat_memilih_penilai_dari_peran_pengurus(): void
    {
        $divisi = Division::create(['nama_sekbid' => 'Sekbid 6: Kewirausahaan']);
        $ketua = $this->buatUser('ketua_pengurus', 'ketua');
        $bukanPenilai = $this->buatUser('siswa_target', 'anggota');

        $this->actingAs($ketua)
            ->from(route('admin.sekbid'))
            ->patch(route('admin.sekbid.penugasan', $divisi), ['id_users' => $bukanPenilai->id_users])
            ->assertRedirect(route('admin.sekbid'))
            ->assertSessionHas('error');

        $this->assertFalse($bukanPenilai->fresh()->isDivisionScoped());
    }

    public function test_komc_bertugas_bisa_mengelola_anggota_di_sekbid_manapun(): void
    {
        $divisiSendiri = Division::create(['nama_sekbid' => 'Sekbid 7: Satu']);
        $divisiLain = Division::create(['nama_sekbid' => 'Sekbid 8: Dua']);
        $komc = $this->buatUser('komc_bertugas', 'komc');
        $komc->sekbids()->attach($divisiSendiri);

        $this->actingAs($komc)
            ->post(route('admin.sekbid.members.store', $divisiLain), ['nama_anggota' => 'Anggota Lintas Sekbid'])
            ->assertRedirect(route('admin.sekbid'));

        $this->assertDatabaseHas('tb_anggota_sekbid', [
            'id_sekbid' => $divisiLain->id,
            'nama_anggota' => 'Anggota Lintas Sekbid',
        ]);
    }

    public function test_penilai_bertugas_hanya_melihat_sekbidnya_sendiri(): void
    {
        $divisiSendiri = Division::create(['nama_sekbid' => 'Sekbid 9: Sendiri']);
        $divisiLain = Division::create(['nama_sekbid' => 'Sekbid 10: Lain']);
        $penilai = $this->buatUser('penilai_bertugas', 'koma');
        $penilai->sekbids()->attach($divisiSendiri);

        $this->actingAs($penilai)->get(route('admin.sekbid'))
            ->assertOk()
            ->assertSee('Sekbid 9: Sendiri')
            ->assertDontSee('Sekbid 10: Lain')
            ->assertDontSee('— Tanpa Penugasan —');
    }

    public function test_admin_ketua_dan_komc_tanpa_penugasan_bisa_menambah_anggota(): void
    {
        $divisi = Division::create(['nama_sekbid' => 'Sekbid 11: Pengurus']);

        foreach (['admin', 'ketua', 'komc'] as $peran) {
            $pengurus = $this->buatUser("pengurus_{$peran}", $peran);

            $this->actingAs($pengurus)
                ->post(route('admin.sekbid.members.store', $divisi), ['nama_anggota' => "Anggota {$peran}"])
                ->assertRedirect(route('admin.sekbid'));
        }

        $this->assertSame(3, DivisionMember::where('id_sekbid', $divisi->id)->count());
    }

    private function buatUser(string $username, string $role): User
    {
        return User::create([
            'username' => $username,
            'email' => "{$username}@osis.id",
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }
}
