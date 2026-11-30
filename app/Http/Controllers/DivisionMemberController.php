<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\DivisionMember;
use App\Models\User;
use App\Services\FotoUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DivisionMemberController extends Controller
{
    public function __construct(private readonly FotoUploadService $fotoUpload)
    {
        $this->middleware('auth');
    }

    public function store(Request $request, Division $division): RedirectResponse
    {
        $this->authorizeDivision($division->id);

        $validated = $request->validate([
            'nama_anggota' => 'required|string|max:100',
            'foto' => ['nullable', 'sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $this->fotoUpload->store($request->file('foto'), 'anggota');
        }

        $division->members()->create($validated);

        return redirect()->route('admin.sekbid')
            ->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function update(Request $request, DivisionMember $member): RedirectResponse
    {
        $validated = $request->validate([
            'nama_anggota' => 'required|string|max:100',
            'id_sekbid' => 'required|exists:tb_sekbid,id',
            'foto' => ['nullable', 'sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $this->authorizeDivision($member->id_sekbid);
        $this->authorizeDivision((int) $validated['id_sekbid']);

        $fotoLama = $member->foto;

        if ($request->hasFile('foto')) {
            $validated['foto'] = $this->fotoUpload->store($request->file('foto'), 'anggota');
        }

        $member->update($validated);

        if ($member->foto !== $fotoLama) {
            $this->fotoUpload->delete($fotoLama);
        }

        return redirect()->route('admin.sekbid')
            ->with('success', 'Anggota berhasil diperbarui.');
    }

    public function destroy(DivisionMember $member): RedirectResponse
    {
        $this->authorizeDivision($member->id_sekbid);

        $foto = $member->foto;
        $member->delete();
        $this->fotoUpload->delete($foto);

        return redirect()->route('admin.sekbid')
            ->with('success', 'Anggota berhasil dihapus.');
    }

    private function authorizeDivision(int|string|null $divisionId): void
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($user->canManageDivisionMembers($divisionId), 403);
    }
}
