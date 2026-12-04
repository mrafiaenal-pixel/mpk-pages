@php
    $user = auth()->user();
    $roleName = $user?->roleLabel() ?? 'Administrator';
    $memilikiPeran = fn(array $roles): bool => $user?->hasAnyRole($roles) ?? false;

    $navItems = [
        // [condition, route, routePattern, icon, label, color]
        'utama' => [
            [true, 'admin.dashboard', 'admin.dashboard', 'fa-solid fa-house-chimney', 'Dashboard', 'blue'],
            [
                $memilikiPeran(['admin', 'ketua', 'komc', 'koma', 'komb', 'guru']),
                'admin.kegiatan',
                'admin.kegiatan*',
                'fa-solid fa-calendar-days',
                'Kegiatan OSIS',
                'blue',
            ],
            [
                $memilikiPeran(['admin', 'ketua', 'komc', 'koma', 'komb', 'guru']),
                'admin.sekbid',
                'admin.sekbid',
                'fa-solid fa-layer-group',
                'Seksi Bidang',
                'blue',
            ],
            [
                $memilikiPeran(['admin', 'ketua', 'komc']),
                'admin.anggota.index',
                'admin.anggota*',
                'fa-solid fa-users',
                'Anggota',
                'blue',
            ],
            [$user !== null, 'admin.vote.index', 'admin.vote*', 'fa-solid fa-ballot-check', 'Voting', 'blue'],
            [
                $user !== null,
                'admin.penilaian',
                'admin.penilaian*',
                'fa-solid fa-chart-simple',
                'Penilaian Kinerja',
                'blue',
            ],
            [
                $memilikiPeran(['admin', 'ketua', 'komc', 'koma', 'komb', 'guru']),
                'admin.rekap',
                'admin.rekap*',
                'fa-solid fa-chart-pie',
                'Rekap Visual',
                'blue',
            ],
            [
                $memilikiPeran(['admin', 'komb', 'guru']),
                'admin.aspirasi',
                'admin.aspirasi*',
                'fa-solid fa-inbox',
                'Aspirasi Masuk',
                'blue',
            ],
        ],
    ];
@endphp

{{-- ===== BRAND / HEADER ===== --}}
<div class="sidebar-brand h-16 flex items-center px-4 border-b border-slate-100 gap-3 shrink-0">
    <div
        class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-700 via-blue-600 to-blue-900 text-white flex items-center justify-center font-bold text-base shadow-md shadow-blue-500/20 shrink-0">
        <i class="fa-solid fa-graduation-cap text-sm"></i>
    </div>
    <div class="sidebar-label min-w-0 flex-1">
        <h1 class="text-sm font-extrabold text-slate-900 tracking-tight flex items-center gap-1.5">
            {{ $site->singkatan }}
            <span
                class="text-[10px] px-1.5 py-0.5 rounded-full bg-blue-50 text-blue-600 font-semibold border border-blue-100">Portal</span>
        </h1>
        <p class="text-[10px] text-slate-400 font-medium truncate">Panel Pengawasan</p>
    </div>
</div>

{{-- ===== NAV LINKS ===== --}}
<div class="flex-1 px-3 py-4 space-y-5 overflow-y-auto">

    {{-- Menu Utama --}}
    <div class="space-y-0.5">
        <p class="sidebar-section-label px-2 text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Menu
            Utama</p>

        {{-- Dashboard --}}
        <a href="{{ route('admin.dashboard') }}"
            class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                  {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            title="Dashboard">
            <i
                class="fa-solid fa-house-chimney w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
            <span class="sidebar-label">Dashboard</span>
            {{-- Tooltip for minimized state --}}
            <span
                class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Dashboard</span>
        </a>

        @if ($memilikiPeran(['admin', 'ketua', 'komc', 'koma', 'komb', 'guru']))
            <a href="{{ route('admin.kegiatan') }}"
                class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                      {{ request()->routeIs('admin.kegiatan*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                title="Kegiatan">
                <i
                    class="fa-solid fa-calendar-days w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.kegiatan*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                <span class="sidebar-label">Kegiatan OSIS</span>
                <span
                    class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Kegiatan
                    OSIS</span>
            </a>
        @endif

        @if ($memilikiPeran(['admin', 'ketua', 'komc', 'koma', 'komb', 'guru']))
            <a href="{{ route('admin.sekbid') }}"
                class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                      {{ request()->routeIs('admin.sekbid') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                title="Seksi Bidang">
                <i
                    class="fa-solid fa-layer-group w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.sekbid') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                <span class="sidebar-label">Seksi Bidang</span>
                <span
                    class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Seksi
                    Bidang</span>
            </a>
        @endif

        @if ($memilikiPeran(['admin', 'ketua', 'komc']))
            <a href="{{ route('admin.anggota.index') }}"
                class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                      {{ request()->routeIs('admin.anggota*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                title="Anggota">
                <i
                    class="fa-solid fa-users w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.anggota*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                <span class="sidebar-label">Anggota</span>
                <span
                    class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Anggota</span>
            </a>
        @endif

        @if ($user !== null)
            <a href="{{ route('admin.vote.index') }}"
                class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                      {{ request()->routeIs('admin.vote*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                title="Voting">
                <i
                    class="fa-solid fa-person-booth w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.vote*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                <span class="sidebar-label">Voting</span>
                <span
                    class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Voting</span>
            </a>
        @endif

        @if ($user !== null)
            <a href="{{ route('admin.penilaian') }}"
                class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                      {{ request()->routeIs('admin.penilaian*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                title="Penilaian Kinerja">
                <i
                    class="fa-solid fa-chart-simple w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.penilaian*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                <span class="sidebar-label">Penilaian Kinerja</span>
                <span
                    class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Penilaian
                    Kinerja</span>
            </a>
        @endif

        @if ($memilikiPeran(['admin', 'ketua', 'komc', 'koma', 'komb', 'guru']))
            <a href="{{ route('admin.rekap') }}"
                class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                      {{ request()->routeIs('admin.rekap*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                title="Rekap Visual">
                <i
                    class="fa-solid fa-chart-pie w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.rekap*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                <span class="sidebar-label">Rekap Visual</span>
                <span
                    class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Rekap
                    Visual</span>
            </a>
        @endif

        @if ($memilikiPeran(['admin', 'komb', 'guru']))
            <a href="{{ route('admin.aspirasi') }}"
                class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                      {{ request()->routeIs('admin.aspirasi*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                title="Aspirasi Masuk">
                <i
                    class="fa-solid fa-inbox w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.aspirasi*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                <span class="sidebar-label">Aspirasi Masuk</span>
                <span
                    class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Aspirasi
                    Masuk</span>
            </a>
        @endif
    </div>

    {{-- Keuangan --}}
    @if ($memilikiPeran(['admin', 'bendahara']))
        <div class="space-y-0.5 pt-3 border-t border-slate-100">
            <p class="sidebar-section-label px-2 text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">
                Keuangan</p>
            <a href="{{ route('admin.bendahara.index') }}"
                class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                      {{ request()->routeIs('admin.bendahara.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                title="Uang Kas">
                <i
                    class="fa-solid fa-wallet w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.bendahara.*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                <span class="sidebar-label">Uang Kas</span>
                <span
                    class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Uang
                    Kas</span>
            </a>
        </div>
    @endif

    {{-- Akun Saya --}}
    <div class="space-y-0.5 pt-3 border-t border-slate-100">
        <p class="sidebar-section-label px-2 text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Akun
            Saya</p>

        <a href="{{ route('admin.notifikasi') }}"
            class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                  {{ request()->routeIs('admin.notifikasi') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            title="Notifikasi">
            <i
                class="fa-regular fa-bell w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.notifikasi') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
            <span class="sidebar-label">Notifikasi</span>
            <span
                class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Notifikasi</span>
        </a>

        <a href="{{ route('admin.profile.index') }}"
            class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                  {{ request()->routeIs('admin.profile*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            title="Profil Saya">
            <i
                class="fa-solid fa-user-gear w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.profile*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
            <span class="sidebar-label">Profil Saya</span>
            <span
                class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Profil
                Saya</span>
        </a>

        <a href="{{ route('admin.daily-life.index') }}"
            class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                  {{ request()->routeIs('admin.daily-life*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
            title="Daily Life">
            <i
                class="fa-solid fa-camera-retro w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.daily-life*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
            <span class="sidebar-label">Daily Life</span>
            <span
                class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Daily
                Life</span>
        </a>
    </div>

    {{-- Pengaturan --}}
    @if ($memilikiPeran(['admin', 'ketua', 'komc', 'guru']))
        <div class="space-y-0.5 pt-3 border-t border-slate-100">
            <p class="sidebar-section-label px-2 text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">
                Pengaturan</p>

            @if ($memilikiPeran(['admin', 'guru']))
                <a href="{{ route('admin.akun.index') }}"
                    class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                          {{ request()->routeIs('admin.akun*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    title="Kelola Akun">
                    <i
                        class="fa-solid fa-user-shield w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.akun*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                    <span class="sidebar-label">Kelola Akun</span>
                    <span
                        class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Kelola
                        Akun</span>
                </a>
            @endif

            @if ($memilikiPeran(['admin', 'guru', 'komb']))
                <a href="{{ route('admin.pengaturan.index') }}"
                    class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                          {{ request()->routeIs('admin.pengaturan*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    title="Profil Organisasi">
                    <i
                        class="fa-solid fa-sliders w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.pengaturan*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                    <span class="sidebar-label">Profil {{ $site->singkatan }}</span>
                    <span
                        class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Profil
                        {{ $site->singkatan }}</span>
                </a>

                <a href="{{ route('admin.calon.index') }}"
                    class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                          {{ request()->routeIs('admin.calon*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    title="Kelola Voting">
                    <i
                        class="fa-solid fa-id-card-clip w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.calon*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                    <span class="sidebar-label">Kelola Voting</span>
                    <span
                        class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Kelola
                        Voting</span>
                </a>

                <a href="{{ route('admin.dokumentasi.index') }}"
                    class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150
                          {{ request()->routeIs('admin.dokumentasi*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    title="Foto Dokumentasi">
                    <i
                        class="fa-solid fa-images w-5 text-center text-sm shrink-0 {{ request()->routeIs('admin.dokumentasi*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-500' }}"></i>
                    <span class="sidebar-label">Foto Dokumentasi</span>
                    <span
                        class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Foto
                        Dokumentasi</span>
                </a>
            @endif
        </div>
    @endif

    {{-- Tautan Lain --}}
    <div class="space-y-0.5 pt-3 border-t border-slate-100">
        <a href="{{ url('/') }}" target="_blank"
            class="sidebar-nav-link group relative flex items-center gap-3 px-2.5 py-2 rounded-xl text-sm font-semibold transition-all duration-150 text-slate-500 hover:bg-slate-50 hover:text-blue-600"
            title="Lihat Halaman Publik">
            <i
                class="fa-solid fa-arrow-up-right-from-square w-5 text-center text-xs shrink-0 text-slate-400 group-hover:text-blue-500"></i>
            <span class="sidebar-label text-xs">Halaman Publik</span>
            <span
                class="sidebar-tooltip absolute left-full ml-3 z-50 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none hidden">Halaman
                Publik</span>
        </a>
    </div>
</div>

{{-- ===== USER FOOTER ===== --}}
<div class="sidebar-footer p-3 border-t border-slate-100 bg-slate-50/50 flex items-center gap-2.5 shrink-0">
    <x-avatar :name="$user->nama_lengkap ?? $user->username" :foto="$user->foto" size="sm" class="shrink-0" />
    <div class="sidebar-user-info min-w-0">
        <p class="text-xs font-bold text-slate-800 truncate">
            {{ $user->nama_lengkap ?? ($user->username ?? 'Administrator') }}</p>
        <p class="text-[10px] text-blue-600 font-semibold truncate">{{ $roleName }}</p>
    </div>
</div>
