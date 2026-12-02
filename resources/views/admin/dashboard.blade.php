@extends('layout.admin')

@section('title', 'Dashboard Utama')

@section('content')
<div class="space-y-8">
    <!-- Page Header & Welcome Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Ikhtisar Dashboard</h1>
            <p class="text-xs text-slate-500 mt-1">Pantau kinerja seksi bidang OSIS dan respon aspirasi siswa secara real-time.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.penilaian') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 transition-all">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Input Penilaian Baru</span>
            </a>
        </div>
    </div>

    <!-- AKSES CEPAT -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="text-[10px] font-black uppercase tracking-widest text-slate-400 mr-1">Akses Cepat:</span>

            <a href="{{ route('admin.penilaian') }}"
               class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition-colors">
                <i class="fa-solid fa-chart-simple text-xs"></i>
                <span>Penilaian</span>
            </a>

            @if($bisaLihatAspirasi)
                <a href="{{ route('admin.aspirasi') }}"
                   class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 text-xs font-bold transition-colors">
                    <i class="fa-solid fa-inbox text-xs"></i>
                    <span>Aspirasi</span>
                    @if($aspirasiMenunggu > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-amber-500 text-white text-[10px] font-black leading-none">{{ $aspirasiMenunggu }}</span>
                    @endif
                </a>
            @endif

            @if($bisaLihatKegiatan)
                <a href="{{ route('admin.kegiatan') }}"
                   class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition-colors">
                    <i class="fa-solid fa-calendar-days text-xs"></i>
                    <span>Kegiatan</span>
                </a>
                <a href="{{ route('admin.sekbid') }}"
                   class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition-colors">
                    <i class="fa-solid fa-layer-group text-xs"></i>
                    <span>Sekbid</span>
                </a>
                <a href="{{ route('admin.rekap') }}"
                   class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-violet-50 hover:bg-violet-100 text-violet-700 text-xs font-bold transition-colors">
                    <i class="fa-solid fa-chart-pie text-xs"></i>
                    <span>Rekap Visual</span>
                </a>
            @endif

            <a href="{{ route('admin.notifikasi') }}"
               class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors ml-auto">
                <i class="fa-regular fa-bell text-xs"></i>
                <span>Notifikasi</span>
            </a>
        </div>
    </div>

    <!-- RINGKASAN STATISTIK -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-5">
        <!-- Card 1 -->
        <a href="{{ $bisaLihatKegiatan ? route('admin.sekbid') : '#' }}"
           class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3 hover:border-blue-300 hover:shadow-md transition-all group block">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider group-hover:text-blue-600 transition-colors">Total Sekbid</span>
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $totalSekbid }}</p>
                <p class="text-xs text-emerald-600 font-semibold flex items-center gap-1 mt-1">
                    <i class="fa-solid fa-circle-check text-[10px]"></i> {{ $totalSekbid }} Seksi Bidang Aktif
                </p>
            </div>
        </a>

        <!-- Card 2: Anggota sesuai cakupan pengguna -->
        <a href="{{ auth()->user()?->hasAnyRole(['admin', 'ketua', 'komc']) ? route('admin.anggota.index') : ($bisaLihatKegiatan ? route('admin.sekbid') : '#') }}"
           class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3 hover:border-violet-300 hover:shadow-md transition-all group block">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider group-hover:text-violet-600 transition-colors">Total Anggota</span>
                <div class="w-9 h-9 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center text-sm font-bold">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            <div>
                <p class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $totalAnggota }}</p>
                <p class="text-xs text-violet-600 font-semibold flex items-center gap-1 mt-1">
                    <i class="fa-solid fa-user-check text-[10px]"></i> Sesuai cakupan akses Anda
                </p>
            </div>
        </a>

        @if($bisaLihatAspirasi)
            <!-- Card 3 -->
            <a href="{{ route('admin.aspirasi') }}"
               class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3 hover:border-indigo-300 hover:shadow-md transition-all group block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider group-hover:text-indigo-600 transition-colors">Aspirasi Masuk</span>
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold">
                        <i class="fa-solid fa-inbox"></i>
                    </div>
                </div>
                <div>
                    <p class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $totalAspirasi }}</p>
                    <p class="text-xs text-blue-600 font-semibold flex items-center gap-1 mt-1">
                        <i class="fa-solid fa-arrow-up text-[10px]"></i> {{ $aspirasiMenunggu }} Menunggu Ditinjau
                    </p>
                </div>
            </a>
        @endif

        @if($bisaLihatPenilaian)
            <!-- Card 4: Indeks Kinerja -->
            <a href="{{ route('admin.penilaian') }}"
               class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3 hover:border-emerald-300 hover:shadow-md transition-all group block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider group-hover:text-emerald-600 transition-colors">Indeks Kinerja</span>
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold">
                        <i class="fa-solid fa-award"></i>
                    </div>
                </div>
                <div>
                    <p class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                        {{ number_format($rataNilai, 2) }}<span class="text-sm font-medium text-slate-400">/100</span>
                    </p>
                    <p class="text-xs font-semibold flex items-center gap-1 mt-1 {{ \App\Services\PenilaiSkor::warnaPredikat($predikat) }} px-2 py-0.5 rounded-full inline-flex w-fit">
                        <i class="fa-solid fa-star text-[10px]"></i> {{ $predikat }}
                    </p>
                    <p class="text-[11px] text-slate-400 mt-1.5">Dari {{ $totalPenilaian }} data penilaian</p>
                </div>
            </a>
        @endif

        @if($bisaLihatKegiatan)
            <!-- Card 5: Progja Terlaksana -->
            <a href="{{ route('admin.kegiatan') }}"
               class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3 hover:border-amber-300 hover:shadow-md transition-all group block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider group-hover:text-amber-600 transition-colors">Progja Terlaksana</span>
                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm font-bold">
                        <i class="fa-solid fa-list-check"></i>
                    </div>
                </div>
                <div>
                    <p class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $persentaseProgja }}%</p>
                    <p class="text-xs text-amber-600 font-semibold flex items-center gap-1 mt-1">
                        <i class="fa-solid fa-clock-rotate-left text-[10px]"></i> Dari {{ $totalProgja }} Program Kerja
                    </p>
                </div>
            </a>
        @endif
    </div>

    @if($bisaLihatPenilaian || $bisaLihatAspirasi)
        <!-- CHARTS SECTION (MIDDLE ROW) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            @if($bisaLihatPenilaian)
                <!-- Area Chart: Tren Penilaian (8 cols) -->
                <div class="lg:col-span-8 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Tren Penilaian Kinerja</h3>
                            <p class="text-xs text-slate-400">Rata-rata nilai dan jumlah penilaian 6 bulan terakhir</p>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-600">
                            6 Bulan Terakhir
                        </span>
                    </div>
                    <div class="h-64 sm:h-72">
                        <canvas id="lineChartAktivitas"></canvas>
                    </div>
                </div>
            @endif

            <!-- Donut Chart & Aspek Breakdown -->
            <div class="{{ $bisaLihatPenilaian ? 'lg:col-span-4' : 'lg:col-span-12' }} bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-5 flex flex-col justify-between">
                @if($bisaLihatAspirasi)
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Distribusi Status Aspirasi</h3>
                        <p class="text-xs text-slate-400 mb-4">Perbandingan status tindak lanjut</p>
                        <div class="h-44 relative flex items-center justify-center">
                            <canvas id="donutChartAspirasi"></canvas>
                        </div>
                    </div>
                @endif

                @if($bisaLihatPenilaian)
                    <!-- Rata-rata seluruh aspek dari data penilaian nyata -->
                    <div class="space-y-3 pt-3 border-t border-slate-100">
                        <p class="text-xs font-bold text-slate-700">Rata-rata Aspek Penilaian:</p>

                        @php $warnaAspek = ['bg-blue-600 text-blue-600', 'bg-emerald-600 text-emerald-600', 'bg-indigo-600 text-indigo-600']; @endphp

                        @foreach($rekapAspek as $index => $aspek)
                            <div class="space-y-1">
                                <div class="flex justify-between text-[11px] font-semibold">
                                    <span class="text-slate-600">{{ $aspek['label'] }}</span>
                                    <span class="{{ $warnaAspek[$index % 3] }}">{{ number_format($aspek['rata'], 1) }}%</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="{{ $warnaAspek[$index % 3] }} h-1.5 rounded-full" style="width: {{ min(100, $aspek['rata']) }}%"></div>
                                </div>
                            </div>
                        @endforeach

                        <a href="{{ route('admin.rekap') }}" class="block text-center text-[11px] font-bold text-blue-600 hover:text-blue-700 pt-1">
                            Lihat Rekap Visual Lengkap <i class="fa-solid fa-chevron-right text-[9px]"></i>
                        </a>
                    </div>

                    <!-- Distribusi Predikat -->
                    <div class="space-y-3 pt-3 border-t border-slate-100">
                        <p class="text-xs font-bold text-slate-700">Distribusi Predikat Kinerja</p>
                        <div class="h-44 relative flex items-center justify-center">
                            <canvas id="donutChartPredikat"></canvas>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if($bisaLihatPenilaian || $bisaLihatAspirasi)
        <!-- REKAP SEKBID & ASPIRASI TERBARU -->
        <div class="grid grid-cols-1 {{ $bisaLihatPenilaian && $bisaLihatAspirasi ? 'lg:grid-cols-2' : 'lg:grid-cols-1' }} gap-6">
            @if($bisaLihatPenilaian)
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden"
                         x-data="{
                             items: @js($rekapSekbid->values()),
                             sortKey: 'rata_nilai',
                             sortDir: 'desc',
                             setSort(key) {
                                 if (this.sortKey === key) {
                                     this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
                                 } else {
                                     this.sortKey = key;
                                     this.sortDir = key === 'nama' ? 'asc' : 'desc';
                                 }
                             },
                             get sortedItems() {
                                 return [...this.items].sort((a, b) => {
                                     let valA = a[this.sortKey];
                                     let valB = b[this.sortKey];
                                     if (this.sortKey === 'nama') {
                                         valA = String(valA).toLowerCase();
                                         valB = String(valB).toLowerCase();
                                         return this.sortDir === 'asc'
                                             ? valA.localeCompare(valB)
                                             : valB.localeCompare(valA);
                                     }
                                     return this.sortDir === 'asc' ? valA - valB : valB - valA;
                                 });
                             }
                         }">
                    <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Rekap Nilai per Sekbid</h3>
                            <p class="text-[11px] text-slate-400 mt-0.5">Rata-rata penilaian pada cakupan divisi Anda.</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <select x-on:change="
                                        const [k, d] = $event.target.value.split(':');
                                        sortKey = k;
                                        sortDir = d;
                                    "
                                    aria-label="Urutkan rekap sekbid"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px] font-semibold text-slate-600 outline-none focus:border-blue-500">
                                <option value="rata_nilai:desc" :selected="sortKey === 'rata_nilai' && sortDir === 'desc'">Nilai Tertinggi</option>
                                <option value="rata_nilai:asc" :selected="sortKey === 'rata_nilai' && sortDir === 'asc'">Nilai Terendah</option>
                                <option value="nama:asc" :selected="sortKey === 'nama' && sortDir === 'asc'">Nama A - Z</option>
                                <option value="nama:desc" :selected="sortKey === 'nama' && sortDir === 'desc'">Nama Z - A</option>
                                <option value="jumlah:desc" :selected="sortKey === 'jumlah' && sortDir === 'desc'">Penilaian Terbanyak</option>
                                <option value="jumlah:asc" :selected="sortKey === 'jumlah' && sortDir === 'asc'">Penilaian Tersedikit</option>
                            </select>
                            <a href="{{ route('admin.rekap') }}" class="text-[11px] font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1 shrink-0">
                                Rekap Lengkap <i class="fa-solid fa-chevron-right text-[9px]"></i>
                            </a>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                                <tr>
                                    <th class="py-3 px-5 sm:px-6">
                                        <button type="button" @click="setSort('nama')" class="inline-flex items-center gap-1.5 hover:text-slate-800 cursor-pointer uppercase">
                                            <span>Seksi Bidang</span>
                                            <i class="fa-solid text-[10px]" :class="sortKey === 'nama' ? (sortDir === 'asc' ? 'fa-sort-up text-blue-600' : 'fa-sort-down text-blue-600') : 'fa-sort text-slate-300'"></i>
                                        </button>
                                    </th>
                                    <th class="py-3 px-5 sm:px-6 text-right">
                                        <button type="button" @click="setSort('rata_nilai')" class="inline-flex items-center gap-1.5 hover:text-slate-800 cursor-pointer uppercase">
                                            <span>Rata-rata</span>
                                            <i class="fa-solid text-[10px]" :class="sortKey === 'rata_nilai' ? (sortDir === 'asc' ? 'fa-sort-up text-blue-600' : 'fa-sort-down text-blue-600') : 'fa-sort text-slate-300'"></i>
                                        </button>
                                    </th>
                                    <th class="py-3 px-5 sm:px-6 text-right">
                                        <button type="button" @click="setSort('jumlah')" class="inline-flex items-center gap-1.5 hover:text-slate-800 cursor-pointer uppercase">
                                            <span>Jumlah</span>
                                            <i class="fa-solid text-[10px]" :class="sortKey === 'jumlah' ? (sortDir === 'asc' ? 'fa-sort-up text-blue-600' : 'fa-sort-down text-blue-600') : 'fa-sort text-slate-300'"></i>
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-if="sortedItems.length === 0">
                                    <tr>
                                        <td colspan="3" class="py-8 text-center text-slate-400">Belum ada penilaian untuk dirangkum.</td>
                                    </tr>
                                </template>
                                <template x-for="sekbid in sortedItems" :key="sekbid.nama">
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="py-3 px-5 sm:px-6 font-bold text-slate-800" x-text="sekbid.nama"></td>
                                        <td class="py-3 px-5 sm:px-6 text-right font-black text-slate-900" x-text="Number(sekbid.rata_nilai).toFixed(2)"></td>
                                        <td class="py-3 px-5 sm:px-6 text-right text-slate-500" x-text="sekbid.jumlah + ' penilaian'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if($bisaLihatAspirasi)
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Aspirasi Terbaru</h3>
                            <p class="text-[11px] text-slate-400 mt-0.5">Lima aspirasi paling baru yang masuk.</p>
                        </div>
                        <a href="{{ route('admin.aspirasi') }}" class="text-[11px] font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1 shrink-0">
                            Lihat Semua <i class="fa-solid fa-chevron-right text-[9px]"></i>
                        </a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse($recentAspirasi as $aspirasi)
                            <div class="px-5 sm:px-6 py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $aspirasi->judul_aspirasi }}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">
                                        {{ $aspirasi->nama_pengirim }} · {{ $aspirasi->category?->nama_kategori ?? 'Tanpa kategori' }}
                                    </p>
                                </div>
                                <span class="shrink-0 px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold">
                                    {{ ucfirst($aspirasi->status_aspirasi) }}
                                </span>
                            </div>
                        @empty
                            <div class="px-5 sm:px-6 py-10 text-center text-slate-400 text-xs">Belum ada aspirasi yang masuk.</div>
                        @endforelse
                    </div>
                </section>
            @endif
        </div>
    @endif

    @if($bisaLihatPenilaian)
        <!-- BOTTOM ROW: RECENT PENILAIAN TABLE -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Rekap Penilaian Kinerja Terbaru</h3>
                <p class="text-xs text-slate-500">Evaluasi berkala terhadap perwakilan dan anggota Seksi Bidang OSIS.</p>
            </div>
            <a href="{{ route('admin.penilaian') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1 self-start sm:self-auto">
                Lihat Semua Penilaian <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-6">Anggota Sekbid</th>
                        <th class="py-3.5 px-6">Seksi Bidang</th>
                        <th class="py-3.5 px-6">Keaktifan GDS</th>
                        <th class="py-3.5 px-6">Piket RO</th>
                        <th class="py-3.5 px-6">Kekompakan</th>
                        <th class="py-3.5 px-6">Nilai</th>
                        <th class="py-3.5 px-6">Tanggal</th>
                        <th class="py-3.5 px-6 text-right">Penilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentPenilaian as $penilaian)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-4 px-6 font-bold text-slate-800">
                                <div class="flex items-center gap-2.5">
                                    <x-avatar :name="$penilaian->divisionMember?->nama_anggota ?? 'A'" :foto="$penilaian->divisionMember?->foto" size="xs" />
                                    <span>{{ $penilaian->divisionMember?->nama_anggota ?? 'Anggota Sekbid' }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-6 text-slate-600">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-medium">
                                    {{ $penilaian->divisionMember?->division?->nama_sekbid ?? 'Sekbid OSIS' }}
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                <span class="font-bold text-emerald-600">{{ $penilaian->aspect?->keaktifan_gds ?? '-' }}</span>
                            </td>
                            <td class="py-4 px-6 text-slate-700">{{ $penilaian->aspect?->piket_ro ?? '-' }}</td>
                            <td class="py-4 px-6 text-slate-700">{{ $penilaian->aspect?->kekompakan ?? '-' }}</td>
                            <td class="py-4 px-6 font-black text-slate-900">
                                {{ $penilaian->aspect?->nilai !== null ? number_format($penilaian->aspect->nilai, 2) : '-' }}
                            </td>
                            <td class="py-4 px-6 text-slate-500">
                                {{ $penilaian->aspect?->tanggal_penilaian?->translatedFormat('d M Y') ?? '-' }}
                            </td>
                            <td class="py-4 px-6 text-right font-medium text-slate-600">
                                {{ $penilaian->user?->username ?? $site->singkatan }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                Belum ada data penilaian tersimpan. Silakan input penilaian kinerja pertama Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Chart === 'undefined') {
            return;
        }

        // Tren nyata: rata-rata nilai & jumlah penilaian per bulan (6 bulan terakhir)
        const canvasLine = document.getElementById('lineChartAktivitas');
        if (canvasLine) {
            const trenLabels = {!! json_encode($trenBulanan->pluck('periode')->values()) !!};
            const trenRata = {!! json_encode($trenBulanan->pluck('rata_nilai')->map(fn($n) => $n ?? 0)->values()) !!};
            const trenJumlah = {!! json_encode($trenBulanan->pluck('jumlah')->values()) !!};

            new Chart(canvasLine.getContext('2d'), {
                type: 'line',
                data: {
                    labels: trenLabels,
                    datasets: [
                        {
                            label: 'Rata-rata Nilai',
                            data: trenRata,
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37, 99, 235, 0.1)',
                            fill: true,
                            tension: 0.4,
                            borderWidth: 2,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Jumlah Penilaian',
                            data: trenJumlah,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.05)',
                            fill: true,
                            tension: 0.4,
                            borderWidth: 2,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                    },
                    scales: {
                        y: { beginAtZero: true, max: 100, grid: { color: '#f1f5f9' }, title: { display: true, text: 'Nilai', font: { size: 10 } } },
                        y1: { position: 'right', beginAtZero: true, grid: { display: false }, title: { display: true, text: 'Jumlah', font: { size: 10 } } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        // Donut Chart Status Aspirasi (termasuk status selain menunggu/proses/selesai)
        const canvasDonut = document.getElementById('donutChartAspirasi');
        if (canvasDonut) {
            new Chart(canvasDonut.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Menunggu', 'Diproses', 'Selesai', 'Lainnya'],
                    datasets: [{
                        data: [{{ $aspirasiMenunggu }}, {{ $aspirasiProses }}, {{ $aspirasiSelesai }}, {{ $aspirasiLainnya }}].map((v) => Number(v) || 0),
                        backgroundColor: ['#f59e0b', '#2563eb', '#10b981', '#94a3b8'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                    },
                    cutout: '70%'
                }
            });
        }

        // Donut Chart Distribusi Predikat
        const canvasPredikat = document.getElementById('donutChartPredikat');
        if (canvasPredikat) {
            const distLabels = {!! json_encode($distribusiPredikat->map(fn($d) => $d['label'])->values()) !!};
            const distData = {!! json_encode($distribusiPredikat->map(fn($d) => $d['jumlah'])->values()) !!};
            const warnaPredikat = { 'Sangat Baik': '#10b981', 'Baik': '#2563eb', 'Cukup': '#f59e0b', 'Perlu Pembinaan': '#c2410c', 'Tidak Memadai': '#dc2626' };

            new Chart(canvasPredikat.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: distLabels,
                    datasets: [{
                        data: distData.map((v) => Number(v) || 0),
                        backgroundColor: distLabels.map((l) => warnaPredikat[l] ?? '#94a3b8'),
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                    },
                    cutout: '70%'
                }
            });
        }
    });
</script>
@endpush
