<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSiteSettingsRequest;
use App\Models\ProfilKepengurusan;
use App\Models\SchoolProfile;
use App\Models\VissionMission;
use App\Services\FotoUploadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class PengaturanController extends Controller
{
    public function __construct(private readonly FotoUploadService $fotoUpload) {}

    /**
     * Tampilkan formulir pengaturan identitas organisasi.
     */
    public function index(): View
    {
        return view('admin.pengaturan');
    }

    /**
     * Simpan identitas, visi misi, komisi, kuota calon, dan struktur pengurus.
     */
    public function update(UpdateSiteSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $fotoBaru = [];
        foreach ($data['pengurus'] as $index => $item) {
            if ($request->hasFile("pengurus.$index.foto")) {
                $fotoBaru[$index] = $this->fotoUpload->store($request->file("pengurus.$index.foto"), 'pengurus');
                unset($data['pengurus'][$index]['foto']);
            }
        }

        $fotoLama = ProfilKepengurusan::query()->pluck('foto', 'id')->all();
        $fotoDihapus = [];

        $komisiDiterima = collect($data['komisi'])->keyBy('kode');
        $data['komisi'] = collect(['A', 'B', 'C'])
            ->map(fn (string $kode): array => (array) $komisiDiterima->get($kode))
            ->values()
            ->all();

        DB::transaction(function () use ($data, $fotoBaru, $fotoLama, &$fotoDihapus): void {
            $profil = SchoolProfile::firstOrNew([]);
            $profil->fill([
                'nama_sekolah' => $data['nama_sekolah'],
                'email_sekolah' => $data['email_sekolah'],
                'nama_mpk' => $data['singkatan'],
                'nama_lengkap' => $data['nama_lengkap'],
                'descripsi_profile' => $data['descripsi_profile'] ?? null,
                'komisi' => $data['komisi'],
                'maksimal_calon' => $data['maksimal_calon'],
            ]);
            $profil->save();

            $visiMisi = VissionMission::firstOrNew([]);
            $visiMisi->fill([
                'visi' => $data['visi'],
                'misi' => implode("\n", array_values(array_filter(
                    array_map('trim', preg_split('/\r?\n/', $data['misi']) ?: []),
                    fn (string $line): bool => $line !== '',
                ))),
            ]);
            $visiMisi->save();

            $keptIds = [];
            foreach ($data['pengurus'] as $index => $item) {
                $pengurus = ! empty($item['id'])
                    ? ProfilKepengurusan::query()->find($item['id']) ?? new ProfilKepengurusan
                    : new ProfilKepengurusan;

                $foto = ! empty($item['id']) ? ($fotoLama[$item['id']] ?? null) : null;

                if (! empty($item['hapus_foto'])) {
                    if ($foto !== null) {
                        $fotoDihapus[] = $foto;
                    }
                    $foto = null;
                }

                if (isset($fotoBaru[$index])) {
                    if ($foto !== null) {
                        $fotoDihapus[] = $foto;
                    }
                    $foto = $fotoBaru[$index];
                }

                $pengurus->fill([
                    'nama_pengurus' => $item['nama_pengurus'],
                    'jabatan_pengurus' => $item['jabatan_pengurus'],
                    'komisi_pengurus' => $item['komisi_pengurus'],
                    'foto' => $foto,
                ]);
                $pengurus->save();

                $keptIds[] = $pengurus->getKey();
            }

            if ($keptIds !== []) {
                $pengurusDihapus = ProfilKepengurusan::query()->whereNotIn('id', $keptIds)->get(['foto']);

                foreach ($pengurusDihapus as $pengurus) {
                    if ($pengurus->foto !== null) {
                        $fotoDihapus[] = $pengurus->foto;
                    }
                }

                ProfilKepengurusan::query()->whereNotIn('id', $keptIds)->delete();
            }
        });

        foreach (array_unique($fotoDihapus) as $path) {
            $this->fotoUpload->delete($path);
        }

        return redirect()->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan organisasi berhasil disimpan.');
    }
}
