<?php

namespace App\Http\Controllers;

use App\Services\FotoUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function __construct(private readonly FotoUploadService $fotoUpload)
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();

        return view('admin.profile', [
            'user' => $user,
            'userRole' => $user->roleLabel(),
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'username' => 'required|string|min:3|max:50|unique:users,username,'.$user->id_users.',id_users',
            'nama_lengkap' => 'nullable|string|max:100',
            'email' => 'required|string|email|max:100|unique:users,email,'.$user->id_users.',id_users',
            'foto' => ['nullable', 'sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => 'nullable|string',
            'new_password' => 'nullable|string|min:6|confirmed',
        ]);

        // Periksa password lama sebelum mengubah atribut apa pun.
        if (! empty($validated['new_password'])
            && (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password))) {
            return back()
                ->withErrors(['current_password' => 'Password lama tidak cocok.'])
                ->withInput($request->except(['current_password', 'new_password', 'new_password_confirmation']));
        }

        $fotoLama = $user->foto;

        $user->username = $validated['username'];
        $user->nama_lengkap = $validated['nama_lengkap'] ?? $user->nama_lengkap;
        $user->email = $validated['email'];

        if ($request->hasFile('foto')) {
            $user->foto = $this->fotoUpload->store($request->file('foto'), 'profile');
        }

        if (! empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
        }

        $user->save();

        if ($user->foto !== $fotoLama) {
            $this->fotoUpload->delete($fotoLama);
        }

        return redirect()->route('admin.profile.index')
            ->with('success', 'Profile berhasil diperbarui.');
    }
}
