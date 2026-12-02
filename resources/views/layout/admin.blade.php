<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin Dashboard') - {{ $site->singkatan }} Portal</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS v4 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- jQuery + DataTables CDN (tabel interaktif) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }

        /* Sidebar transition */
        #app-sidebar {
            transition: width 0.2s cubic-bezier(.4,0,.2,1);
        }
        #app-sidebar.resizing {
            transition: none !important;
        }
        #app-sidebar.minimized {
            width: 4.5rem !important;
        }
        #app-sidebar .sidebar-label,
        #app-sidebar .sidebar-section-label,
        #app-sidebar .sidebar-user-info {
            transition: opacity 0.15s ease, width 0.15s ease;
        }
        #app-sidebar.minimized .sidebar-label,
        #app-sidebar.minimized .sidebar-section-label,
        #app-sidebar.minimized .sidebar-user-info {
            display: none;
        }
        #app-sidebar.minimized .sidebar-brand {
            justify-content: center;
        }
        #app-sidebar.minimized .sidebar-nav-link {
            justify-content: center;
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }
        #app-sidebar.minimized .sidebar-nav-link span {
            display: none;
        }
        #app-sidebar.minimized .sidebar-footer {
            justify-content: center;
        }
        #app-sidebar.minimized .sidebar-footer-logout {
            margin: 0 auto;
        }
        #app-sidebar .sidebar-tooltip {
            display: none;
        }
        #app-sidebar.minimized .sidebar-nav-link:hover .sidebar-tooltip {
            display: flex;
        }

        /* Toast notifications */
        .toast-enter { animation: toastIn .35s cubic-bezier(.22,1,.36,1) both; }
        .toast-leave { animation: toastOut .25s ease forwards; }
        @keyframes toastIn {
            from { opacity: 0; transform: translateX(100%); }
            to   { opacity: 1; transform: translateX(0); }
        }
        @keyframes toastOut {
            from { opacity: 1; transform: translateX(0); }
            to   { opacity: 0; transform: translateX(100%); }
        }

        /* Modal / Confirm dialog custom */
        .modal-overlay {
            background: rgba(2, 6, 23, 0.65);
            backdrop-filter: blur(4px);
        }
        .modal-box {
            animation: modalIn .3s cubic-bezier(.22,1,.36,1) both;
        }
        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.93) translateY(16px); }
            to   { opacity: 1; transform: scale(1)   translateY(0); }
        }
    </style>
    @stack('styles')
</head>
<body class="h-full antialiased text-slate-800 bg-slate-100/70"
      x-data="{
          sidebarOpen: false,
          sidebarMinimized: localStorage.getItem('sidebarMinimized') === 'true',
          sidebarWidth: Math.min(360, Math.max(200, parseInt(localStorage.getItem('sidebarWidth') || '256', 10) || 256)),
          isResizing: false,
          toggleMinimize() {
              this.sidebarMinimized = !this.sidebarMinimized;
              localStorage.setItem('sidebarMinimized', this.sidebarMinimized);
          },
          startResize(e) {
              e.preventDefault();
              this.isResizing = true;
              const startX = e.clientX;
              const startWidth = this.sidebarMinimized ? 72 : this.sidebarWidth;

              const onMouseMove = (moveEvent) => {
                  const newWidth = startWidth + (moveEvent.clientX - startX);
                  if (newWidth < 120) {
                      this.sidebarMinimized = true;
                      localStorage.setItem('sidebarMinimized', 'true');
                  } else {
                      this.sidebarMinimized = false;
                      this.sidebarWidth = Math.min(360, Math.max(200, newWidth));
                      localStorage.setItem('sidebarMinimized', 'false');
                      localStorage.setItem('sidebarWidth', String(this.sidebarWidth));
                  }
              };

              const onMouseUp = () => {
                  this.isResizing = false;
                  window.removeEventListener('mousemove', onMouseMove);
                  window.removeEventListener('mouseup', onMouseUp);
              };

              window.addEventListener('mousemove', onMouseMove);
              window.addEventListener('mouseup', onMouseUp);
          }
      }"
      :class="isResizing ? 'select-none cursor-col-resize' : ''">

    <div class="h-dvh flex overflow-hidden">
        <!-- SIDEBAR FOR DESKTOP -->
        <aside id="app-sidebar"
               class="hidden lg:flex lg:flex-col relative h-full bg-white border-r border-slate-200/90 shrink-0 select-none overflow-hidden"
               :class="{ 'minimized': sidebarMinimized, 'resizing': isResizing }"
               :style="{ width: sidebarMinimized ? '4.5rem' : sidebarWidth + 'px' }">
            @include('layout.sidebar')

            <!-- Drag Resize Handle -->
            <div @mousedown="startResize($event)"
                 title="Geser untuk ubah lebar sidebar"
                 class="absolute top-0 right-0 bottom-0 w-1.5 cursor-col-resize hover:bg-blue-500/30 active:bg-blue-500/50 transition-colors z-30 group flex items-center justify-center">
                <span class="w-0.5 h-8 rounded-full bg-slate-300 opacity-0 group-hover:opacity-100 transition-opacity"></span>
            </div>
        </aside>

        <!-- MAIN WRAPPER -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <!-- TOP NAVBAR -->
            <header class="h-16 bg-white border-b border-slate-200/90 px-4 sm:px-6 flex items-center justify-between gap-4 shrink-0 shadow-sm">
                <!-- Left: Mobile menu + Sidebar toggle + Search -->
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <!-- Mobile menu button -->
                    <button type="button" @click="sidebarOpen = true"
                            class="lg:hidden p-2 rounded-xl text-slate-500 hover:bg-slate-100 transition-colors">
                        <i class="fa-solid fa-bars text-base"></i>
                    </button>

                    <!-- Desktop sidebar minimize toggle -->
                    <button type="button" @click="toggleMinimize()"
                            class="hidden lg:flex p-2 rounded-xl text-slate-500 hover:bg-slate-100 hover:text-blue-600 transition-colors cursor-pointer"
                            :title="sidebarMinimized ? 'Perluas sidebar' : 'Perkecil sidebar'">
                        <i class="fa-solid text-sm" :class="sidebarMinimized ? 'fa-angles-right' : 'fa-angles-left'"></i>
                    </button>

                    <!-- Search -->
                    <form method="GET" action="{{ route('admin.search') }}" class="relative w-full min-w-0 max-w-xs">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                        <input type="search" name="q" value="{{ request('q') }}"
                               aria-label="Cari sekbid, anggota, aspirasi, atau kegiatan"
                               placeholder="Cari data..."
                               class="w-full pl-9 pr-4 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition-all text-slate-800">
                    </form>
                </div>

                <!-- Right: Notifications + Date + User -->
                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Notification Bell -->
                    <a href="{{ route('admin.notifikasi') }}"
                       class="relative w-9 h-9 rounded-xl bg-slate-50 hover:bg-blue-50 text-slate-500 hover:text-blue-600 flex items-center justify-center text-sm border border-slate-200/60 transition-colors"
                       title="Notifikasi">
                        <i class="fa-regular fa-bell"></i>
                        @php
                            $notifCount = \App\Models\Aspiration::where('status_aspirasi','menunggu')->count();
                        @endphp
                        @if($notifCount > 0)
                            <span class="absolute -top-1 -right-1 min-w-[1.1rem] h-[1.1rem] flex items-center justify-center rounded-full bg-blue-600 text-white text-[9px] font-black ring-2 ring-white px-0.5">
                                {{ $notifCount > 99 ? '99+' : $notifCount }}
                            </span>
                        @endif
                    </a>

                    <!-- Date Badge -->
                    <div class="hidden md:flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200/70 text-[11px] text-slate-500 font-medium">
                        <i class="fa-regular fa-calendar text-blue-500 text-xs"></i>
                        <span>{{ now()->translatedFormat('d F Y') }}</span>
                    </div>

                    <!-- User Info & Logout -->
                    <div class="flex items-center gap-2.5 pl-2 border-l border-slate-200">
                        <a href="{{ route('admin.profile.index') }}" class="flex items-center gap-2 hover:opacity-80 transition-opacity" title="Profil Saya">
                            <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-blue-600 to-blue-900 text-white flex items-center justify-center font-bold text-xs shadow-sm">
                                {{ strtoupper(substr(auth()->user()->username ?? 'A', 0, 1)) }}
                            </div>
                            <div class="hidden sm:block text-left">
                                <p class="text-xs font-bold text-slate-800 leading-tight">{{ auth()->user()->username ?? 'Admin' }}</p>
                                <p class="text-[10px] text-slate-400 leading-tight">{{ auth()->user()->roleLabel() ?? auth()->user()->role }}</p>
                            </div>
                        </a>

                        <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                            @csrf
                            <button type="submit" title="Keluar"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/70 text-xs font-bold transition-colors cursor-pointer">
                                <i class="fa-solid fa-right-from-bracket text-xs"></i>
                                <span class="hidden md:inline">Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <!-- MOBILE SIDEBAR OVERLAY -->
            <div x-show="sidebarOpen"
                 class="relative z-50 lg:hidden"
                 x-transition:enter="transition-opacity ease-linear duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-linear duration-300"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="sidebarOpen = false"></div>
                <div class="fixed inset-y-0 left-0 flex w-full max-w-xs flex-col bg-white shadow-2xl">
                    <div class="absolute top-3 right-3 z-10">
                        <button @click="sidebarOpen = false" class="p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>
                    <div class="flex-1 flex flex-col min-h-0">
                        @include('layout.sidebar')
                    </div>
                </div>
            </div>

            <!-- MAIN CONTENT AREA -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-6">
                <!-- Flash Notifications -->
                @if(session('success'))
                    <div x-data="{ show: true }"
                         x-show="show"
                         x-init="setTimeout(() => show = false, 5000)"
                         x-transition:enter="toast-enter"
                         x-transition:leave="toast-leave"
                         class="mb-5 flex items-center gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold shadow-sm">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-circle-check text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-black text-emerald-900 text-xs">Berhasil!</p>
                            <p class="text-emerald-700 text-[11px] mt-0.5">{{ session('success') }}</p>
                        </div>
                        <button @click="show = false" class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-100 hover:text-emerald-800 transition-colors">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div x-data="{ show: true }"
                         x-show="show"
                         x-init="setTimeout(() => show = false, 7000)"
                         class="mb-5 flex items-center gap-3 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold shadow-sm">
                        <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-circle-exclamation text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-black text-rose-900 text-xs">Terjadi Kesalahan</p>
                            <p class="text-rose-700 text-[11px] mt-0.5">{{ session('error') }}</p>
                        </div>
                        <button @click="show = false" class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-100 hover:text-rose-800 transition-colors">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                @endif

                @if(session('warning'))
                    <div x-data="{ show: true }"
                         x-show="show"
                         x-init="setTimeout(() => show = false, 6000)"
                         class="mb-5 flex items-center gap-3 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold shadow-sm">
                        <div class="w-8 h-8 rounded-xl bg-amber-400 text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-black text-amber-900 text-xs">Perhatian</p>
                            <p class="text-amber-700 text-[11px] mt-0.5">{{ session('warning') }}</p>
                        </div>
                        <button @click="show = false" class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-100 hover:text-amber-800 transition-colors">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
