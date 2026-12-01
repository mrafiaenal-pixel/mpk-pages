<?php

namespace Tests\Feature;

use App\Models\Aspiration;
use App\Models\Division;
use App\Models\DivisionMember;
use App\Models\KategoriAspirasi;
use App\Models\WorkProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_menampilkan_kategori_aspirasi_dan_tidak_menampilkan_status_rekayasa(): void
    {
        KategoriAspirasi::create([
            'kode_kategori' => 'SARPRAS',
            'nama_kategori' => 'Sarana & Prasarana Sekolah',
        ]);

        $this->get(route('home'))
            ->assertSee('Formulir Aspirasi')
            ->assertSee('Sarana & Prasarana Sekolah')
            ->assertDontSee('Periode Evaluasi Aktif')
            ->assertDontSee('Kompilasi Komisi B');
    }

    public function test_landing_menampilkan_setiap_sekbid_beserta_anggotanya(): void
    {
        $sekbid = Division::create(['nama_sekbid' => 'Sekbid 1: Ketaqwaan']);
        DivisionMember::create(['id_sekbid' => $sekbid->id, 'nama_anggota' => 'Anggota Ketaqwaan']);

        $sekbidKedua = Division::create(['nama_sekbid' => 'Sekbid 2: Kreativitas']);
        DivisionMember::create(['id_sekbid' => $sekbidKedua->id, 'nama_anggota' => 'Anggota Kreativitas']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Sekbid 1: Ketaqwaan')
            ->assertSee('Anggota Ketaqwaan')
            ->assertSee('Sekbid 2: Kreativitas')
            ->assertSee('Anggota Kreativitas');
    }

    public function test_landing_menampilkan_sembilan_program_kerja_terbaru(): void
    {
        foreach (range(1, 10) as $nomor) {
            $namaProgja = $nomor === 1 ? 'Program Kerja Paling Lama' : "Program Kerja {$nomor}";

            $progja = WorkProgram::create([
                'nama_progja' => $namaProgja,
                'deskripsi_progja' => "Deskripsi program kerja {$nomor}",
                'status_progja' => 'terlaksana',
            ]);
            $progja->forceFill(['created_at' => now()->subDays(11 - $nomor)])->save();
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('progjas', fn ($progjas): bool => $progjas->total() === 10 && $progjas->count() === 9)
            ->assertSee('Program Kerja 10')
            ->assertSee('Program Kerja 2')
            ->assertDontSee('Program Kerja Paling Lama');
    }

    public function test_landing_menampilkan_tiga_aspirasi_terbaru(): void
    {
        KategoriAspirasi::create([
            'kode_kategori' => 'SARPRAS',
            'nama_kategori' => 'Sarana & Prasarana Sekolah',
        ]);

        foreach (range(1, 5) as $nomor) {
            Aspiration::create([
                'nama_pengirim' => 'Siswa',
                'judul_aspirasi' => "Aspirasi {$nomor}",
                'deskripsi_aspirasi' => "Deskripsi aspirasi {$nomor}",
                'status_aspirasi' => 'menunggu',
                'kode_kategori' => 'SARPRAS',
            ]);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Aspirasi 5')
            ->assertSee('Aspirasi 3')
            ->assertDontSee('Aspirasi 2')
            ->assertDontSee('Aspirasi 1');
    }
}
