@extends('layout.admin')

@section('title', 'Notifikasi')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Notifikasi</h1>
            <p class="text-xs text-slate-500 mt-1">Ringkasan aktivitas dan item yang memerlukan perhatian Anda.</p>
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center mb-3">
                <i class="fa-solid fa-clock text-sm"></i>
            </div>
            <p class="text-2xl font-black text-slate-900">{{ $aspirasiMenunggu->count() }}</p>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wide mt-1">Aspirasi Menunggu</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
            <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-500 flex items-center justify-center mb-3">
                <i class="fa-solid fa-spinner text-sm"></i>
            </div>
            <p class="text-2xl font-black text-slate-900">{{ $aspirasiProses->count() }}</p>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wide mt-1">Sedang Diproses</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center mb-3">
                <i class="fa-solid fa-chart-simple text-sm"></i>
            </div>
            <p class="text-2xl font-black text-slate-900">{{ $penilaianTerbaru->count() }}</p>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wide mt-1">Penilaian Terbaru</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
            <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-500 flex items-center justify-center mb-3">
                <i class="fa-solid fa-calendar-days text-sm"></i>
            </div>
            <p class="text-2xl font-black text-slate-900">{{ $kegiatanMendatang->count() }}</p>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wide mt-1">Kegiatan Aktif</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Aspirasi Menunggu --}}
        @if($aspirasiMenunggu->isNotEmpty() || $aspirasiProses->isNotEmpty())
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center">
                        <i class="fa-solid fa-inbox text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-black text-slate-900">Aspirasi Butuh Tindakan</h2>
                        <p class="text-[11px] text-slate-400">Aspirasi menunggu review atau masih diproses</p>
                    </div>
                    <span class="ml-auto inline-flex items-center gap-1 px-2 py-1 rounded-full bg-amber-100 text-amber-700 text-[10px] font-black">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse inline-block"></span>
                        {{ $aspirasiMenunggu->count() }} menunggu
                    </span>
                </div>
                <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                    @forelse($aspirasiMenunggu as $item)
                        <div class="px-5 py-3 flex items-start gap-3 hover:bg-slate-50 transition-colors">
                            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-regular fa-clock text-xs"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ $item->judul_aspirasi }}</p>
                                <p class="text-[10px] text-slate-400 mt-0.5">
                                    {{ $item->is_anonim ? 'Anonim' : ($item->nama_pengirim ?: 'Tanpa nama') }}
                                    @if($item->category)
                                        · <span class="text-blue-500">{{ $item->category->nama_kategori }}</span>
                                    @endif
                                </p>
                            </div>
                            <span class="shrink-0 px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 text-[9px] font-black uppercase">
                                Menunggu
                            </span>
                        </div>
                    @empty
                    @endforelse

                    @foreach($aspirasiProses as $item)
                        <div class="px-5 py-3 flex items-start gap-3 hover:bg-slate-50 transition-colors">
                            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-solid fa-spinner text-xs"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ $item->judul_aspirasi }}</p>
                                <p class="text-[10px] text-slate-400 mt-0.5">
                                    {{ $item->is_anonim ? 'Anonim' : ($item->nama_pengirim ?: 'Tanpa nama') }}
                                    @if($item->category)
                                        · <span class="text-blue-500">{{ $item->category->nama_kategori }}</span>
                                    @endif
                                </p>
                            </div>
                            <span class="shrink-0 px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[9px] font-black uppercase">
                                Proses
                            </span>
                        </div>
                    @endforeach

                    @if($aspirasiMenunggu->isEmpty() && $aspirasiProses->isEmpty())
                        <div class="px-5 py-10 text-center">
                            <i class="fa-solid fa-check-circle text-2xl text-emerald-400 mb-2"></i>
                            <p class="text-xs font-bold text-slate-500">Tidak ada aspirasi yang perlu ditangani</p>
                        </div>
                    @endif
                </div>
                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50">
                    <a href="{{ route('admin.aspirasi') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1">
                        Kelola Semua Aspirasi <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </section>
        @else
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center">
                        <i class="fa-solid fa-inbox text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-black text-slate-900">Aspirasi</h2>
                        <p class="text-[11px] text-slate-400">Tidak ada akses atau semua sudah ditangani</p>
                    </div>
                </div>
                <div class="px-5 py-10 text-center">
                    <i class="fa-solid fa-circle-check text-3xl text-emerald-400 mb-3"></i>
                    <p class="text-sm font-bold text-slate-600">Semua bersih!</p>
                    <p class="text-xs text-slate-400 mt-1">Tidak ada aspirasi yang perlu ditindaklanjuti.</p>
                </div>
            </section>
        @endif

        {{-- Penilaian & Kegiatan --}}
        <div class="space-y-5">
            {{-- Penilaian Terbaru --}}
            @if($penilaianTerbaru->isNotEmpty())
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center">
                            <i class="fa-solid fa-chart-simple text-sm"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-900">Penilaian Terbaru</h2>
                            <p class="text-[11px] text-slate-400">10 penilaian kinerja terakhir</p>
                        </div>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($penilaianTerbaru as $penilaian)
                            <div class="px-5 py-3 flex items-center gap-3">
                                <x-avatar :name="$penilaian->divisionMember?->nama_anggota ?? 'A'" :foto="$penilaian->divisionMember?->foto" size="sm" class="shrink-0" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $penilaian->divisionMember?->nama_anggota ?? 'Anggota Sekbid' }}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ $penilaian->divisionMember?->division?->nama_sekbid ?? '-' }}</p>
                                </div>
                                <span class="shrink-0 font-black text-sm text-slate-900">
                                    {{ $penilaian->aspect?->nilai !== null ? number_format($penilaian->aspect->nilai, 1) : '-' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                    <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50">
                        <a href="{{ route('admin.penilaian') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1">
                            Lihat Semua Penilaian <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </section>
            @endif

            {{-- Kegiatan Aktif --}}
            @if($kegiatanMendatang->isNotEmpty())
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-500 flex items-center justify-center">
                            <i class="fa-solid fa-calendar-days text-sm"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-900">Kegiatan Aktif</h2>
                            <p class="text-[11px] text-slate-400">Program kerja yang sedang berjalan/direncanakan</p>
                        </div>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($kegiatanMendatang as $kegiatan)
                            <div class="px-5 py-3 flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-500 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-list-check text-xs"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $kegiatan->nama_progja }}</p>
                                    <p class="text-[10px] text-slate-400 truncate">{{ ucfirst(str_replace('_', ' ', $kegiatan->status_progja)) }}</p>
                                </div>
                                @if($kegiatan->status_progja === 'berjalan')
                                    <span class="shrink-0 px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[9px] font-black">Berjalan</span>
                                @else
                                    <span class="shrink-0 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[9px] font-black">Rencana</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50">
                        <a href="{{ route('admin.kegiatan') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1">
                            Lihat Semua Kegiatan <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </section>
            @endif

            @if($penilaianTerbaru->isEmpty() && $kegiatanMendatang->isEmpty())
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-10 text-center">
                    <i class="fa-regular fa-bell-slash text-3xl text-slate-300 mb-3"></i>
                    <p class="text-sm font-bold text-slate-500">Tidak ada notifikasi lain</p>
                    <p class="text-xs text-slate-400 mt-1">Semua kegiatan dan penilaian sudah diproses.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
