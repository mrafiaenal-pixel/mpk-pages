<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * Tampilkan daftar akun pengguna dan ringkasan peran.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('username', 'like', "%{$search}%")
                        ->orWhere('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter !== '' && in_array($roleFilter, User::ROLES, true), function ($query) use ($roleFilter): void {
                $query->where(function ($subQuery) use ($roleFilter): void {
                    $subQuery->where('role', $roleFilter)
                        ->orWhere('role_tambahan', $roleFilter);
                });
            })
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 WHEN role = 'umum' THEN 2 ELSE 1 END")
            ->orderBy('username')
            ->paginate(15)
            ->withQueryString();

        $totalUsers = User::count();
        $totalUmum = User::where('role', 'umum')->count();
        $totalPengurus = $totalUsers - $totalUmum;

        return view('admin.akun', [
            'users' => $users,
            'roles' => User::ROLE_LABELS,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'totalUsers' => $totalUsers,
            'totalUmum' => $totalUmum,
            'totalPengurus' => $totalPengurus,
        ]);
    }

    /**
     * Buat akun pengguna baru dari dashboard admin.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:50', 'unique:users,username'],
            'nama_lengkap' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
            'role' => ['required', 'string', Rule::in(User::ROLES)],
            'role_tambahan' => ['nullable', 'string', Rule::in(User::ROLES)],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'username.unique' => 'Username ini sudah terdaftar.',
            'email.unique' => 'Email ini sudah digunakan.',
        ]);

        $roleTambahan = ($validated['role_tambahan'] ?? null) ?: null;
        if ($roleTambahan === $validated['role']) {
            $roleTambahan = null;
        }

        User::create([
            'username' => $validated['username'],
            'nama_lengkap' => $validated['nama_lengkap'] ?? null,
            'email' => $validated['email'],
            'role' => $validated['role'],
            'role_tambahan' => $roleTambahan,
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.akun.index')
            ->with('success', "Akun {$validated['username']} berhasil dibuat.");
    }

    /**
     * Perbarui data akun dan peran pengguna.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:50', Rule::unique('users', 'username')->ignore($user->id_users, 'id_users')],
            'nama_lengkap' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id_users, 'id_users')],
            'role' => ['required', 'string', Rule::in(User::ROLES)],
            'role_tambahan' => ['nullable', 'string', Rule::in(User::ROLES)],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'username.unique' => 'Username ini sudah terdaftar.',
            'email.unique' => 'Email ini sudah digunakan.',
        ]);

        $actor = $request->user();
        $isSelf = $user->id_users === $actor->id_users;
        if ($isSelf) {
            $peranBaru = array_filter([$validated['role'], $validated['role_tambahan'] ?? null]);
            if ($actor->isAdmin() && ! in_array('admin', $peranBaru, true)) {
                return back()->with('error', 'Anda tidak dapat menghapus peran admin dari akun Anda sendiri.');
            }
            if (! $actor->isAdmin() && $actor->isGuru() && ! in_array('guru', $peranBaru, true)) {
                return back()->with('error', 'Anda tidak dapat menghapus peran guru dari akun Anda sendiri.');
            }
        }

        $roleTambahan = ($validated['role_tambahan'] ?? null) ?: null;
        if ($roleTambahan === $validated['role']) {
            $roleTambahan = null;
        }

        $payload = [
            'username' => $validated['username'],
            'nama_lengkap' => $validated['nama_lengkap'] ?? null,
            'email' => $validated['email'],
            'role' => $validated['role'],
            'role_tambahan' => $roleTambahan,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()->route('admin.akun.index')
            ->with('success', "Akun {$user->username} berhasil diperbarui.");
    }

    /**
     * Hapus akun pengguna.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id_users === $request->user()->id_users) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $username = $user->username;
        $user->delete();

        return redirect()->route('admin.akun.index')
            ->with('success', "Akun {$username} berhasil dihapus.");
    }
}
