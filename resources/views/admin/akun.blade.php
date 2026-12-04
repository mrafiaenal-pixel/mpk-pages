@extends('layout.admin')

@section('title', 'Kelola Akun')

@section('content')
    <div class="space-y-6" x-data="{ editingUser: null }">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Kelola Akun</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Buat, atur peran, dan kelola akses akun pengguna portal {{ $site->singkatan }}.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">
                    <i class="fa-solid fa-users"></i> {{ $totalUsers }} Total Akun
                </span>
                <span
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">
                    <i class="fa-solid fa-user-shield"></i> {{ $totalPengurus }} Pengurus
                </span>
                <span
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200">
                    <i class="fa-solid fa-user"></i> {{ $totalUmum }} Umum
                </span>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 px-5 py-3 text-xs font-semibold">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Tambah Akun Baru -->
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-5">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="fa-solid fa-user-plus text-sm"></i>
                </div>
                <div>
                    <h2 class="text-sm font-black text-slate-900">Tambah Akun Baru</h2>
                    <p class="text-[11px] text-slate-400">Akun yang dibuat melalui formulir ini dapat langsung diberi peran
                        pengurus atau umum.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.akun.store') }}"
                class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
                @csrf
                <div class="sm:col-span-3">
                    <label for="username" class="block text-[11px] font-bold text-slate-500 mb-1">Username <span
                            class="text-rose-500">*</span></label>
                    <input type="text" id="username" name="username" required maxlength="50"
                        value="{{ old('username') }}" placeholder="Contoh: rafi_komc"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden">
                </div>
                <div class="sm:col-span-3">
                    <label for="nama_lengkap" class="block text-[11px] font-bold text-slate-500 mb-1">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="100"
                        value="{{ old('nama_lengkap') }}" placeholder="Opsional"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden">
                </div>
                <div class="sm:col-span-3">
                    <label for="email" class="block text-[11px] font-bold text-slate-500 mb-1">Email <span
                            class="text-rose-500">*</span></label>
                    <input type="email" id="email" name="email" required maxlength="100" value="{{ old('email') }}"
                        placeholder="nama@sekolah.sch.id"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden">
                </div>
                <div class="sm:col-span-3">
                    <label for="password" class="block text-[11px] font-bold text-slate-500 mb-1">Kata Sandi <span
                            class="text-rose-500">*</span></label>
                    <input type="password" id="password" name="password" required minlength="6"
                        placeholder="Min. 6 karakter"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden">
                </div>
                <div class="sm:col-span-4">
                    <label for="role" class="block text-[11px] font-bold text-slate-500 mb-1">Peran Utama <span
                            class="text-rose-500">*</span></label>
                    <select id="role" name="role" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden cursor-pointer">
                        @foreach ($roles as $key => $label)
                            <option value="{{ $key }}" @selected(old('role', 'anggota') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-4">
                    <label for="role_tambahan" class="block text-[11px] font-bold text-slate-500 mb-1">Peran
                        Tambahan</label>
                    <select id="role_tambahan" name="role_tambahan"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden cursor-pointer">
                        <option value="">— Tidak ada —</option>
                        @foreach ($roles as $key => $label)
                            @if ($key !== 'umum')
                                <option value="{{ $key }}" @selected(old('role_tambahan') === $key)>{{ $label }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-4 flex justify-end">
                    <button type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 transition-all cursor-pointer">
                        <i class="fa-solid fa-plus"></i>
                        <span>Buat Akun</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- Daftar Akun -->
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div
                class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-black text-slate-900">Daftar Akun Terdaftar</h2>
                    <p class="text-[11px] text-slate-400">Ubah peran akun umum menjadi pengurus atau kelola akses pengguna.
                    </p>
                </div>
                <form method="GET" action="{{ route('admin.akun.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari username / email..."
                        class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden">
                    <select name="role"
                        class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden cursor-pointer">
                        <option value="">Semua Peran</option>
                        @foreach ($roles as $key => $label)
                            <option value="{{ $key }}" @selected($roleFilter === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit"
                        class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-colors cursor-pointer">
                        Filter
                    </button>
                    @if ($search !== '' || $roleFilter !== '')
                        <a href="{{ route('admin.akun.index') }}"
                            class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-black uppercase tracking-wider text-slate-400">
                            <th class="py-3 px-5">Pengguna</th>
                            <th class="py-3 px-4">Email</th>
                            <th class="py-3 px-4">Peran</th>
                            <th class="py-3 px-4">Akses Dashboard</th>
                            <th class="py-3 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse ($users as $akun)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3.5 px-5">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :name="$akun->nama_lengkap ?? $akun->username" :foto="$akun->foto" size="sm" />
                                        <div>
                                            <p class="font-bold text-slate-900">{{ $akun->username }}</p>
                                            @if ($akun->nama_lengkap)
                                                <p class="text-[11px] text-slate-400">{{ $akun->nama_lengkap }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600">{{ $akun->email }}</td>
                                <td class="py-3.5 px-4">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $akun->isUmum() ? 'bg-slate-100 text-slate-700' : 'bg-blue-50 text-blue-700' }}">
                                        {{ $akun->roleLabel() }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4">
                                    @if ($akun->hasDashboardAccess())
                                        <span
                                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700">
                                            <i class="fa-solid fa-circle-check"></i> Aktif
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-400">
                                            <i class="fa-solid fa-ban"></i> Aspirasi Saja
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                            @click="editingUser = {{ Js::from([
                                                'id' => $akun->id_users,
                                                'username' => $akun->username,
                                                'nama_lengkap' => $akun->nama_lengkap ?? '',
                                                'email' => $akun->email,
                                                'role' => $akun->role,
                                                'role_tambahan' => $akun->role_tambahan ?? '',
                                                'action' => route('admin.akun.update', $akun),
                                            ]) }}"
                                            class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 font-bold text-[11px] transition-colors cursor-pointer">
                                            <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                                        </button>
                                        @if ($akun->id_users !== auth()->id())
                                            <form method="POST" action="{{ route('admin.akun.destroy', $akun) }}"
                                                onsubmit="return confirm('Hapus akun {{ $akun->username }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-[11px] transition-colors cursor-pointer">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-400 text-xs">
                                    Belum ada akun yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">
                    {{ $users->links() }}
                </div>
            @endif
        </section>

        <!-- Modal Edit Akun -->
        <div x-show="editingUser !== null" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
            <div @click.outside="editingUser = null"
                class="w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200 p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Edit Akun</h3>
                        <p class="text-[11px] text-slate-400">Perbarui identitas, peran, atau kata sandi akun.</p>
                    </div>
                    <button type="button" @click="editingUser = null"
                        class="text-slate-400 hover:text-slate-700 cursor-pointer">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <template x-if="editingUser !== null">
                    <form method="POST" :action="editingUser.action" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">Username</label>
                                <input type="text" name="username" required maxlength="50"
                                    x-model="editingUser.username"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" maxlength="100"
                                    x-model="editingUser.nama_lengkap"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 mb-1">Email</label>
                            <input type="email" name="email" required maxlength="100" x-model="editingUser.email"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">Peran Utama</label>
                                <select name="role" required x-model="editingUser.role"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden cursor-pointer">
                                    @foreach ($roles as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">Peran Tambahan</label>
                                <select name="role_tambahan" x-model="editingUser.role_tambahan"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden cursor-pointer">
                                    <option value="">— Tidak ada —</option>
                                    @foreach ($roles as $key => $label)
                                        @if ($key !== 'umum' && $key !== 'admin')
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 mb-1">Kata Sandi Baru
                                (opsional)</label>
                            <input type="password" name="password" minlength="6"
                                placeholder="Kosongkan jika tidak diubah"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-hidden">
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editingUser = null"
                                class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-600/20 cursor-pointer">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
@endsection
