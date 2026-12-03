<?php

namespace App\Http\Controllers;

use App\Models\Aspiration;
use App\Models\KategoriAspirasi;
use App\Services\SiteSettings;
use Illuminate\Http\Request;

class AspirationController extends Controller
{
    public function __construct(private readonly SiteSettings $site) {}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('welcome');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // validasi input sebelum data disimpan ke model Aspiration
        $validateData = $request->validate([
            'nama_pengirim' => 'nullable|string|max:100',
            'is_anonim' => 'nullable|boolean',
            'judul_aspirasi' => 'required|string|max:200',
            'kode_kategori' => 'required|string|max:50',
            'jenis_aspirasi' => 'nullable|in:osis,sekolah',
            'deskripsi_aspirasi' => 'required|string|max:2000',
        ]);

        // Handle anonim checkbox
        $user = auth()->user();
        $defaultNama = $user ? ($user->nama_lengkap ?: $user->username) : 'Siswa';
        $namaPengirim = $request->boolean('is_anonim')
            ? 'Anonim'
            : (($validateData['nama_pengirim'] ?? null) ?: $defaultNama);

        $jenisAspirasi = $validateData['jenis_aspirasi'] ?? Aspiration::JENIS_OSIS;

        // Ensure category exists or create fallback if needed
        if (! KategoriAspirasi::where('kode_kategori', $validateData['kode_kategori'])->exists()) {
            KategoriAspirasi::firstOrCreate(
                ['kode_kategori' => $validateData['kode_kategori']],
                ['nama_kategori' => ucwords(str_replace('_', ' ', $validateData['kode_kategori']))]
            );
        }

        Aspiration::create([
            'nama_pengirim' => $namaPengirim,
            'judul_aspirasi' => $validateData['judul_aspirasi'],
            'deskripsi_aspirasi' => $validateData['deskripsi_aspirasi'],
            'status_aspirasi' => 'menunggu',
            'id_users' => auth()->id() ?? null,
            'kode_kategori' => $validateData['kode_kategori'],
            'jenis_aspirasi' => $jenisAspirasi,
        ]);

        $tujuanPesan = $jenisAspirasi === Aspiration::JENIS_SEKOLAH
            ? 'Aspirasi Sekolah Anda berhasil dikirim dan langsung diteruskan ke Guru Pembina!'
            : 'Aspirasi OSIS Anda berhasil dikirim dan akan segera ditinjau oleh Komisi B!';

        return redirect()->back()->with('success', $tujuanPesan);
    }
}
