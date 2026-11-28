<?php

namespace Tests\Feature;

use App\Models\KategoriAspirasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AspirasiSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_submit_aspirasi(): void
    {
        KategoriAspirasi::create([
            'kode_kategori' => 'SARPRAS',
            'nama_kategori' => 'Sarana & Prasarana',
        ]);

        $response = $this->post('/aspirasi', [
            'nama_pengirim' => 'Rafi Pratama',
            'judul_aspirasi' => 'Pembersihan AC Kelas',
            'kode_kategori' => 'SARPRAS',
            'deskripsi_aspirasi' => 'AC di ruang XI PPLG 3 kurang dingin.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tr_aspirasi', [
            'judul_aspirasi' => 'Pembersihan AC Kelas',
            'nama_pengirim' => 'Rafi Pratama',
            'status_aspirasi' => 'menunggu',
        ]);
    }

    public function test_user_can_submit_aspirasi_anonymously(): void
    {
        KategoriAspirasi::create([
            'kode_kategori' => 'SARPRAS',
            'nama_kategori' => 'Sarana & Prasarana',
        ]);

        $response = $this->post('/aspirasi', [
            'is_anonim' => '1',
            'judul_aspirasi' => 'Usulan Tempat Sampah',
            'kode_kategori' => 'SARPRAS',
            'deskripsi_aspirasi' => 'Perlu tambahan tempat sampah di lorong.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tr_aspirasi', [
            'judul_aspirasi' => 'Usulan Tempat Sampah',
            'nama_pengirim' => 'Anonim',
        ]);
    }

    public function test_nama_pengirim_kosong_disimpan_sebagai_siswa(): void
    {
        KategoriAspirasi::create([
            'kode_kategori' => 'SARPRAS',
            'nama_kategori' => 'Sarana & Prasarana',
        ]);

        $this->post('/aspirasi', [
            'nama_pengirim' => '',
            'judul_aspirasi' => 'Aspirasi Tanpa Nama',
            'kode_kategori' => 'SARPRAS',
            'deskripsi_aspirasi' => 'Aspirasi dikirim tanpa mengisi nama.',
        ])->assertRedirect();

        $this->assertDatabaseHas('tr_aspirasi', [
            'judul_aspirasi' => 'Aspirasi Tanpa Nama',
            'nama_pengirim' => 'Siswa',
            'status_aspirasi' => 'menunggu',
        ]);
    }

    public function test_field_nama_pengirim_tidak_dikirim_disimpan_sebagai_siswa(): void
    {
        KategoriAspirasi::create([
            'kode_kategori' => 'SARPRAS',
            'nama_kategori' => 'Sarana & Prasarana',
        ]);

        $this->post('/aspirasi', [
            'judul_aspirasi' => 'Aspirasi Tanpa Field Nama',
            'kode_kategori' => 'SARPRAS',
            'deskripsi_aspirasi' => 'Field nama sengaja dihapus dari payload.',
        ])->assertRedirect();

        $this->assertDatabaseHas('tr_aspirasi', [
            'judul_aspirasi' => 'Aspirasi Tanpa Field Nama',
            'nama_pengirim' => 'Siswa',
            'status_aspirasi' => 'menunggu',
        ]);
    }

    public function test_tamu_bisa_mengirim_aspirasi(): void
    {
        KategoriAspirasi::create([
            'kode_kategori' => 'SARPRAS',
            'nama_kategori' => 'Sarana & Prasarana',
        ]);

        $this->assertGuest();

        $this->post(route('aspirasi.store'), [
            'nama_pengirim' => 'Siswa Tamu',
            'judul_aspirasi' => 'Aspirasi dari Tamu',
            'kode_kategori' => 'SARPRAS',
            'deskripsi_aspirasi' => 'Tamu tidak perlu login untuk mengirim aspirasi.',
        ])->assertRedirect();

        $this->assertGuest();
        $this->assertDatabaseHas('tr_aspirasi', [
            'judul_aspirasi' => 'Aspirasi dari Tamu',
            'nama_pengirim' => 'Siswa Tamu',
            'status_aspirasi' => 'menunggu',
            'id_users' => null,
        ]);
    }
}
