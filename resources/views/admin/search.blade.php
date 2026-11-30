@extends('layout.admin')

@section('title', 'Hasil Pencarian')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Hasil Pencarian</h1>
            <p class="text-xs text-slate-500 mt-1">
                @if($q !== '')
                    Menampilkan hasil untuk <span class="font-bold text-blue-600">"{{ $q }}"</span>
                    @php $total = $sekbids->count() + $anggotas->count() + $aspirasis->count() + $progjas->count(); @endphp
                    — <span class="font-semibold">{{ $total }}</span> hasil ditemukan
                @else
                    Gunakan kolom pencarian di atas untuk mencari data.
                @endif
            </p>
        </div>

        {{-- Search form --}}
        <form method="GET" action="{{ route('admin.search') }}" class="flex gap-2">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                <input type="search" name="q" value="{{ $q }}"
                       placeholder="Cari sekbid, anggota, aspirasi..."
                       class="pl-9 pr-4 py-2.5 rounded-xl bg-white border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition-all text-slate-800 w-64">
            </div>
            <button type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition-colors">
                Cari
            </button>
        </form>
    </div>

    @if($q === '')
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-14 text-center">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-magnifying-glass text-2xl text-slate-400"></i>
            </div>
            <p class="text-base font-black text-slate-700">Cari apa yang kamu butuhkan</p>
            <p class="text-xs text-slate-400 mt-2 max-w-xs mx-auto">Ketik nama seksi bidang, anggota, judul aspirasi, atau nama program kerja di kolom pencarian.</p>
        </div>
    @else
        @php
            $total = $sekbids->count() + $anggotas->count() + $aspirasis->count() + $progjas->count();
        @endphp

        @if($total === 0)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-14 text-center">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-face-frown-open text-2xl text-slate-400"></i>
                </div>
                <p class="text-base font-black text-slate-700">Tidak ada hasil untuk "{{ $q }}"</p>
                <p class="text-xs text-slate-400 mt-2">Coba gunakan kata kunci yang berbeda atau lebih umum.</p>
            </div>
        @else
            {{-- Summary badges --}}
            <div class="flex flex-wrap gap-2">
                @if($sekbids->isNotEmpty())
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-blue-700 text-xs font-bold">
                        <i class="fa-solid fa-layer-group text-[10px]"></i>
                        {{ $sekbids->count() }} Seksi Bidang
                    </span>
                @endif
                @if($anggotas->isNotEmpty())
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-100 text-emerald-700 text-xs font-bold">
                        <i class="fa-solid fa-users text-[10px]"></i>
                        {{ $anggotas->count() }} Anggota
                    </span>
                @endif
                @if($aspirasis->isNotEmpty())
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-100 text-amber-700 text-xs font-bold">
                        <i class="fa-solid fa-inbox text-[10px]"></i>
                        {{ $aspirasis->count() }} Aspirasi
                    </span>
                @endif
                @if($progjas->isNotEmpty())
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 border border-indigo-100 text-indigo-700 text-xs font-bold">
                        <i class="fa-solid fa-calendar-days text-[10px]"></i>
                        {{ $progjas->count() }} Program Kerja
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                {{-- Seksi Bidang --}}
                @if($sekbids->isNotEmpty())
                    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                                <i class="fa-solid fa-layer-group text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <h2 class="text-sm font-black text-slate-900">Seksi Bidang</h2>
                            </div>
                            <span class="text-[10px] font-black text-slate-400 bg-slate-100 px-2 py-1 rounded-lg">{{ $sekbids->count() }}</span>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @foreach($sekbids as $sekbid)
                                <a href="{{ route('admin.penilaian', ['divisi' => $sekbid->id]) }}"
                                   class="flex items-center gap-3 px-5 py-3.5 hover:bg-slate-50 transition-colors group">
                                    <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 font-black text-xs">
                                        {{ $loop->iteration }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold text-slate-800 group-hover:text-blue-600 transition-colors">{{ $sekbid->nama_sekbid }}</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">{{ $sekbid->members->count() }} anggota terdaftar</p>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-blue-500 transition-colors"></i>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Anggota --}}
                @if($anggotas->isNotEmpty())
                    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <i class="fa-solid fa-users text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <h2 class="text-sm font-black text-slate-900">Anggota Sekbid</h2>
                            </div>
                            <span class="text-[10px] font-black text-slate-400 bg-slate-100 px-2 py-1 rounded-lg">{{ $anggotas->count() }}</span>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @foreach($anggotas as $anggota)
                                <a href="{{ route('admin.penilaian', ['divisi' => $anggota->id_sekbid]) }}"
                                   class="flex items-center gap-3 px-5 py-3.5 hover:bg-slate-50 transition-colors group">
                                    <x-avatar :name="$anggota->nama_anggota" :foto="$anggota->foto" size="sm" class="shrink-0" />
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold text-slate-800 group-hover:text-emerald-600 transition-colors">{{ $anggota->nama_anggota }}</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">{{ $anggota->division?->nama_sekbid ?? '-' }}</p>
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-emerald-500 transition-colors"></i>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Aspirasi --}}
                @if($aspirasis->isNotEmpty())
                    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                                <i class="fa-solid fa-inbox text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <h2 class="text-sm font-black text-slate-900">Aspirasi</h2>
                            </div>
                            <span class="text-[10px] font-black text-slate-400 bg-slate-100 px-2 py-1 rounded-lg">{{ $aspirasis->count() }}</span>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @foreach($aspirasis as $aspirasi)
                                <a href="{{ route('admin.aspirasi', ['q' => $q]) }}"
                                   class="block px-5 py-3.5 hover:bg-slate-50 transition-colors group">
                                    <div class="flex items-start justify-between gap-3">
                                        <p class="text-xs font-bold text-slate-800 group-hover:text-amber-600 transition-colors line-clamp-1">{{ $aspirasi->judul_aspirasi }}</p>
                                        @php
                                            $statusClass = match($aspirasi->status_aspirasi) {
                                                'selesai' => 'bg-emerald-100 text-emerald-700',
                                                'proses' => 'bg-blue-100 text-blue-700',
                                                'ditolak' => 'bg-red-100 text-red-700',
                                                default => 'bg-amber-100 text-amber-700',
                                            };
                                        @endphp
                                        <span class="shrink-0 px-2 py-0.5 rounded-full text-[9px] font-black {{ $statusClass }}">
                                            {{ ucfirst($aspirasi->status_aspirasi) }}
                                        </span>
                                    </div>
                                    <p class="text-[10px] text-slate-400 mt-1">
                                        {{ $aspirasi->is_anonim ? 'Anonim' : ($aspirasi->nama_pengirim ?: 'Tanpa nama') }}
                                    </p>
                                </a>
                            @endforeach
                        </div>
                        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50">
                            <a href="{{ route('admin.aspirasi', ['q' => $q]) }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1">
                                Lihat di halaman Aspirasi <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>
                    </section>
                @endif

                {{-- Program Kerja --}}
                @if($progjas->isNotEmpty())
                    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <i class="fa-solid fa-calendar-days text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <h2 class="text-sm font-black text-slate-900">Program Kerja</h2>
                            </div>
                            <span class="text-[10px] font-black text-slate-400 bg-slate-100 px-2 py-1 rounded-lg">{{ $progjas->count() }}</span>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @foreach($progjas as $progja)
                                <a href="{{ route('admin.kegiatan', ['q' => $q]) }}"
                                   class="block px-5 py-3.5 hover:bg-slate-50 transition-colors group">
                                    <div class="flex items-start justify-between gap-3">
                                        <p class="text-xs font-bold text-slate-800 group-hover:text-indigo-600 transition-colors line-clamp-1">{{ $progja->nama_progja }}</p>
                                        <span class="shrink-0 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[9px] font-black">
                                            {{ ucfirst(str_replace('_', ' ', $progja->status_progja)) }}
                                        </span>
                                    </div>
                                    @if($progja->deskripsi_progja)
                                        <p class="text-[10px] text-slate-400 mt-1 line-clamp-1">{{ $progja->deskripsi_progja }}</p>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50">
                            <a href="{{ route('admin.kegiatan', ['q' => $q]) }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1">
                                Lihat di halaman Kegiatan <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>
                    </section>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection
