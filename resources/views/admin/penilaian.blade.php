@extends('layout.admin')

@section('title', 'Penilaian Kinerja Sekbid')

@section('content')
    @php
        $divisionNames = auth()->user()->sekbids->pluck('nama_sekbid');

        if (auth()->user()->division !== null) {
            $divisionNames->prepend(auth()->user()->division->nama_sekbid);
        }
    @endphp
    <div class="space-y-6" x-data="{ modalOpen: false, validasiSekbidOpen: false, validasiSemuaOpen: false }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Penilaian Kinerja Anggota Sekbid</h1>
                <p class="text-xs text-slate-500 mt-1">
                    @if (auth()->user()->isDivisionScoped())
                        Anda menangani <span class="font-bold text-blue-600">{{ $divisionNames->join(', ') }}</span>.
                    @else
                        Evaluasi kedisiplinan dan capaian kegiatan OSIS berdasarkan 6 aspek standar.
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if (auth()->user()->canManagePenilaian())
                    <a href="{{ route('admin.penilaian.export', request()->query()) }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-xs transition-all">
                        <i class="fa-solid fa-file-excel text-emerald-600"></i>
                        <span>Export Excel</span>
                    </a>
                    <a href="{{ route('admin.penilaian.export.pdf', request()->query()) }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-xs transition-all">
                        <i class="fa-solid fa-file-pdf text-rose-600"></i>
                        <span>Export PDF</span>
                    </a>
                @endif
                @if ($canValidatePenilaian ?? false)
                    <button type="button" @click="validasiSekbidOpen = true"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition-all cursor-pointer">
                        <i class="fa-solid fa-clipboard-check text-xs"></i>
                        <span>Validasi Sekbid
                            ({{ \Carbon\Carbon::createFromFormat('Y-m', $periodeBulan)->translatedFormat('M Y') }})</span>
                    </button>
                    <button type="button" @click="validasiSemuaOpen = true"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow-md shadow-teal-600/20 transition-all cursor-pointer">
                        <i class="fa-solid fa-check-double text-xs"></i>
                        <span>Validasi Semua</span>
                    </button>
                @endif
            </div>
        </div>

        @if (auth()->user()->canViewPenilaianDaftar())
            <!-- Statistik Singkat -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Jumlah Penilaian</p>
                    <p class="text-2xl font-black text-slate-900 mt-1">{{ $statistik['jumlah'] }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rata-rata Nilai</p>
                    <p class="text-2xl font-black text-blue-600 mt-1">{{ number_format($statistik['rataNilai'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nilai Tertinggi</p>
                    <p class="text-2xl font-black text-emerald-600 mt-1">{{ number_format($statistik['tertinggi'], 2) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nilai Terendah</p>
                    <p class="text-2xl font-black text-rose-600 mt-1">{{ number_format($statistik['terendah'], 2) }}</p>
                </div>
            </div>

            <!-- Filter -->
            <form method="GET" action="{{ route('admin.penilaian') }}"
                class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-8 gap-3">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Cari</label>
                    <input type="text" name="q" value="{{ $filterAktif['q'] ?? '' }}"
                        placeholder="Nama anggota atau {{ $site->singkatan }} penilai..."
                        class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden focus:border-blue-500 focus:bg-white">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Divisi / Sekbid</label>
                    <select name="divisi" onchange="this.form.submit()" @disabled(auth()->user()->isDivisionScoped())
                        class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden focus:border-blue-500 focus:bg-white disabled:opacity-60">
                        <option value="">Semua Divisi</option>
                        @foreach ($divisiList as $divisi)
                            <option value="{{ $divisi->id }}" @selected(($filterAktif['divisi'] ?? null) == $divisi->id)>{{ $divisi->nama_sekbid }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Anggota</label>
                    <select name="anggota" onchange="this.form.submit()"
                        class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden focus:border-blue-500 focus:bg-white">
                        <option value="">Semua Anggota</option>
                        @foreach ($anggotaList as $anggota)
                            <option value="{{ $anggota->id }}" @selected(($filterAktif['anggota'] ?? null) == $anggota->id)>{{ $anggota->nama_anggota }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Penilai</label>
                    <select name="penilai" onchange="this.form.submit()"
                        class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden focus:border-blue-500 focus:bg-white">
                        <option value="">Semua Penilai</option>
                        @foreach ($penilaiList as $penilai)
                            <option value="{{ $penilai->id_users }}" @selected(($filterAktif['penilai'] ?? null) == $penilai->id_users)>{{ $penilai->username }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Dari</label>
                    <input type="date" name="dari" value="{{ $filterAktif['dari'] ?? '' }}"
                        class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden focus:border-blue-500 focus:bg-white">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Sampai</label>
                    <input type="date" name="sampai" value="{{ $filterAktif['sampai'] ?? '' }}"
                        class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden focus:border-blue-500 focus:bg-white">
                </div>

                <div class="sm:col-span-2 lg:col-span-8 flex items-center gap-2">
                    <button type="submit"
                        class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs">
                        <i class="fa-solid fa-filter mr-1"></i>Terapkan Filter
                    </button>
                    @if (count($filterAktif) > 0)
                        <a href="{{ route('admin.penilaian') }}"
                            class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 font-bold text-xs hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            @if ($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (($canValidatePenilaian ?? false) && $divisiList->isNotEmpty())
                <!-- Status Validasi Per Sekbid (Bulanan) -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">Status Validasi Sekbid —
                                {{ \Carbon\Carbon::createFromFormat('Y-m', $periodeBulan)->translatedFormat('F Y') }}</h2>
                            <p class="text-[11px] text-slate-500">Validasi oleh Guru dilakukan per seksi bidang, satu kali
                                setiap bulan.</p>
                        </div>
                        <form method="GET" action="{{ route('admin.penilaian') }}" class="flex items-center gap-2">
                            <input type="month" name="periode_bulan" value="{{ $periodeBulan }}"
                                onchange="this.form.submit()"
                                class="px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 outline-hidden">
                        </form>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach ($divisiList as $div)
                            @php $val = $validasiSekbidMap->get($div->id); @endphp
                            <div
                                class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl border {{ $val ? ($val->status_validasi === 'disetujui' ? 'bg-emerald-50/70 border-emerald-200' : 'bg-rose-50/70 border-rose-200') : 'bg-slate-50 border-slate-200/80' }}">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $div->nama_sekbid }}</p>
                                    @if ($val)
                                        <p class="text-[10px] text-slate-500 truncate">
                                            oleh {{ $val->validator?->username ?? 'Guru' }} &middot;
                                            {{ $val->validated_at?->translatedFormat('d M Y') }}
                                        </p>
                                    @endif
                                </div>
                                @if ($val)
                                    <span
                                        class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $val->status_validasi === 'disetujui' ? 'bg-emerald-100 text-emerald-700 border-emerald-300' : 'bg-rose-100 text-rose-700 border-rose-300' }}">
                                        {{ $val->statusLabel() }}
                                    </span>
                                @else
                                    <span
                                        class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Belum Divalidasi
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Tabel Penilaian -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table id="tabelPenilaian" class="w-full text-left text-xs">
                        <thead
                            class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="py-3.5 px-6">Anggota Dinilai</th>
                                <th class="py-3.5 px-6">Seksi Bidang</th>
                                <th class="py-3.5 px-6">Keaktifan GDS</th>
                                <th class="py-3.5 px-6">Piket RO</th>
                                <th class="py-3.5 px-6">Kekompakan</th>
                                <th class="py-3.5 px-6">Komunikasi</th>
                                <th class="py-3.5 px-6">Rapat</th>
                                <th class="py-3.5 px-6">Progja</th>
                                <th class="py-3.5 px-6">Nilai</th>
                                <th class="py-3.5 px-6">Predikat</th>
                                <th class="py-3.5 px-6">Tanggal</th>
                                <th class="py-3.5 px-6">Validasi</th>
                                <th class="py-3.5 px-6 text-right">Penilai</th>
                                <th class="py-3.5 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($penilaians as $item)
                                @php $aspek = $item->aspect; @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-4 px-6 font-bold text-slate-900">
                                        <div class="flex items-center gap-2.5">
                                            <x-avatar :name="$item->divisionMember?->nama_anggota ?? 'A'" :foto="$item->divisionMember?->foto" size="xs" />
                                            <span>{{ $item->divisionMember?->nama_anggota ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-slate-600">
                                        <span
                                            class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-medium">
                                            {{ $item->divisionMember?->division?->nama_sekbid ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 font-bold text-emerald-600">{{ $aspek?->keaktifan_gds ?? '-' }}
                                    </td>
                                    <td class="py-4 px-6 text-slate-700">{{ $aspek?->piket_ro ?? '-' }}</td>
                                    <td class="py-4 px-6 text-slate-700">{{ $aspek?->kekompakan ?? '-' }}</td>
                                    <td class="py-4 px-6 text-slate-700">{{ $aspek?->komunikasi ?? '-' }}</td>
                                    <td class="py-4 px-6 text-slate-700">{{ $aspek?->kehadiran_rapat ?? '-' }}</td>
                                    <td class="py-4 px-6 text-slate-700">{{ $aspek?->kegiatan_progja ?? '-' }}</td>
                                    <td class="py-4 px-6 font-black text-slate-900">
                                        {{ $aspek?->nilai !== null ? number_format($aspek->nilai, 2) : '-' }}
                                    </td>
                                    <td class="py-4 px-6">
                                        @if ($aspek?->nilai !== null)
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ \App\Services\PenilaiSkor::warnaPredikat($aspek->predikat()) }}">
                                                {{ $aspek->predikat() }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6 text-slate-500">
                                        {{ $aspek?->tanggal_penilaian?->translatedFormat('d M Y') ?? '-' }}
                                    </td>
                                    <td class="py-4 px-6">
                                        @php
                                            $statusValidasi =
                                                $item->status_validasi ?? \App\Models\Assesment::VALIDASI_MENUNGGU;
                                            $warnaValidasi = match ($statusValidasi) {
                                                \App\Models\Assesment::VALIDASI_DISETUJUI
                                                    => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                \App\Models\Assesment::VALIDASI_DITOLAK
                                                    => 'bg-rose-50 text-rose-700 border-rose-200',
                                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                                            };
                                        @endphp
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $warnaValidasi }}">
                                            {{ $item->validasiLabel() }}
                                        </span>
                                        @if ($item->validator)
                                            <p class="text-[10px] text-slate-400 mt-0.5">
                                                oleh {{ $item->validator->username }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6 text-right text-slate-600 font-medium">
                                        {{ $item->user?->username ?? $site->singkatan }}
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        @if ($showEditButtons)
                                            <form action="{{ route('admin.penilaian.destroy', $item->id) }}"
                                                method="POST" onsubmit="return confirm('Hapus data penilaian ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus"
                                                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @if ($aspek?->catatan_terhadap_anggota || $item->catatan_validasi)
                                    <tr class="bg-slate-50/50">
                                        <td colspan="14" class="px-6 py-2.5 text-[11px] text-slate-600 space-y-1">
                                            @if ($aspek?->catatan_terhadap_anggota)
                                                <div>
                                                    <i class="fa-solid fa-note-sticky text-blue-400 mr-1"></i>
                                                    <span class="font-bold text-slate-700">Catatan:</span>
                                                    {{ $aspek->catatan_terhadap_anggota }}
                                                </div>
                                            @endif
                                            @if ($item->catatan_validasi)
                                                <div>
                                                    <i class="fa-solid fa-clipboard-check text-emerald-500 mr-1"></i>
                                                    <span class="font-bold text-slate-700">Catatan Validasi:</span>
                                                    {{ $item->catatan_validasi }}
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="14" class="py-8 text-center text-slate-400">
                                        Belum ada riwayat penilaian kinerja.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($penilaians->hasPages())
                    <div class="p-4 border-t border-slate-100">
                        {{ $penilaians->links() }}
                    </div>
                @endif
            </div>
        @endif

        <!-- FORM INPUT PENILAIAN (TABEL, SEMUA ANGGOTA) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <form action="{{ route('admin.penilaian.store') }}" method="POST">
                @csrf

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-5 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                            <i class="fa-solid fa-award"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Formulir Penilaian Kinerja</h3>
                            <p class="text-xs text-slate-400">Isi penilaian 6 aspek untuk anggota. Baris kosong dilewati. Nilai dihitung otomatis.</p>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label for="tanggal_penilaian" class="block text-[11px] font-bold text-slate-700">Tanggal Penilaian</label>
                        <input type="datetime-local" id="tanggal_penilaian" name="tanggal_penilaian" required
                            value="{{ now()->format('Y-m-d\TH:i') }}"
                            class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-4">Anggota Sekbid</th>
                                <th class="py-3 px-4">Seksi Bidang</th>
                                @foreach (\App\Services\PenilaiSkor::RUBRIK as $kolom => $opsi)
                                    <th class="py-3 px-4">{{ \App\Services\PenilaiSkor::LABEL_ASPEK[$kolom] }}</th>
                                @endforeach
                                <th class="py-3 px-4">Inisiatif Bantuan (+{{ \App\Services\PenilaiSkor::BONUS_INISIATIF }})</th>
                                <th class="py-3 px-4">Catatan & Masukan Pembinaan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($anggotaList as $anggota)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3 px-4 font-bold text-slate-900 whitespace-nowrap">
                                        <input type="hidden" name="penilaian[{{ $anggota->id }}][id_anggota_sekbid]" value="{{ $anggota->id }}">
                                        <div class="flex items-center gap-2.5">
                                            <x-avatar :name="$anggota->nama_anggota ?? 'A'" :foto="$anggota->foto" size="xs" />
                                            <span>{{ $anggota->nama_anggota }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-medium">
                                            {{ $anggota->division->nama_sekbid ?? '-' }}
                                        </span>
                                    </td>
                                    @foreach (\App\Services\PenilaiSkor::RUBRIK as $kolom => $opsi)
                                        <td class="py-3 px-4">
                                            <select name="penilaian[{{ $anggota->id }}][{{ $kolom }}]"
                                                class="w-full min-w-[140px] px-2 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden focus:border-blue-500 focus:bg-white">
                                                <option value="">—</option>
                                                @foreach ($opsi as $label => $poin)
                                                    <option value="{{ $label }}">{{ ucfirst($label) }} ({{ $poin }} poin)</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    @endforeach
                                    <td class="py-3 px-4 text-center">
                                        <input type="checkbox" name="penilaian[{{ $anggota->id }}][inisiatif_bantuan]" value="1"
                                            class="w-4 h-4 text-blue-600 rounded">
                                    </td>
                                    <td class="py-3 px-4">
                                        <input type="text" name="penilaian[{{ $anggota->id }}][catatan_terhadap_anggota]"
                                            placeholder="Catatan evaluasi kinerja..."
                                            class="w-full min-w-[180px] px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden focus:border-blue-500 focus:bg-white">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="py-8 text-center text-slate-400">
                                        Tidak ada anggota sekbid yang dapat Anda nilai. Hubungi ketua {{ $site->singkatan }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-end gap-3 p-5 border-t border-slate-100">
                    <button type="submit" @disabled($anggotaList->isEmpty())
                        class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 disabled:opacity-50">
                        Simpan Semua Penilaian
                    </button>
                </div>
            </form>
        </div>

        @if ($canValidatePenilaian ?? false)
            <!-- MODAL VALIDASI PER SEKBID (BULANAN) -->
            <div x-show="validasiSekbidOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="validasiSekbidOpen = false"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative w-full max-w-md bg-white rounded-3xl p-6 shadow-2xl space-y-5">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900">Validasi Penilaian Per Sekbid</h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">Berlaku satu kali setiap bulan per seksi
                                    bidang.</p>
                            </div>
                            <button type="button" @click="validasiSekbidOpen = false"
                                class="p-1.5 text-slate-400 hover:text-slate-600">
                                <i class="fa-solid fa-xmark text-base"></i>
                            </button>
                        </div>

                        <form action="{{ route('admin.penilaian.validasi-sekbid') }}" method="POST" class="space-y-4">
                            @csrf

                            <div class="space-y-1">
                                <label class="block text-[11px] font-bold text-slate-700">Seksi Bidang <span
                                        class="text-rose-500">*</span></label>
                                <select name="id_sekbid" required
                                    class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden">
                                    <option value="">Pilih Seksi Bidang...</option>
                                    @foreach ($divisiList as $div)
                                        @php $sudah = $validasiSekbidMap->has($div->id); @endphp
                                        <option value="{{ $div->id }}" @disabled($sudah)>
                                            {{ $div->nama_sekbid }}{{ $sudah ? ' (Sudah divalidasi bulan ini)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label class="block text-[11px] font-bold text-slate-700">Periode Bulan <span
                                        class="text-rose-500">*</span></label>
                                <input type="month" name="periode_bulan" value="{{ $periodeBulan }}" required
                                    class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden">
                            </div>

                            <div class="space-y-1">
                                <label class="block text-[11px] font-bold text-slate-700">Keputusan Validasi <span
                                        class="text-rose-500">*</span></label>
                                <select name="status_validasi" required
                                    class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden">
                                    <option value="{{ \App\Models\Assesment::VALIDASI_DISETUJUI }}">Setujui (Tervalidasi)
                                    </option>
                                    <option value="{{ \App\Models\Assesment::VALIDASI_DITOLAK }}">Tolak Validasi</option>
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label class="block text-[11px] font-bold text-slate-700">Catatan Validasi <span
                                        class="text-slate-400 font-normal">(opsional)</span></label>
                                <textarea name="catatan_validasi" rows="3" placeholder="Tambahkan catatan validasi bulanan..."
                                    class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden resize-none"></textarea>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                                <button type="button" @click="validasiSekbidOpen = false"
                                    class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">
                                    Batal
                                </button>
                                <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20">
                                    Simpan Validasi Sekbid
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- MODAL VALIDASI SEMUA SEKBID (BULANAN) -->
            <div x-show="validasiSemuaOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="validasiSemuaOpen = false"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative w-full max-w-md bg-white rounded-3xl p-6 shadow-2xl space-y-5">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900">Validasi Semua Seksi Bidang</h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">Memvalidasi sekaligus seluruh seksi bidang
                                    yang belum divalidasi pada periode bulan dipilih.</p>
                            </div>
                            <button type="button" @click="validasiSemuaOpen = false"
                                class="p-1.5 text-slate-400 hover:text-slate-600">
                                <i class="fa-solid fa-xmark text-base"></i>
                            </button>
                        </div>

                        <form action="{{ route('admin.penilaian.validasi-semua-sekbid') }}" method="POST"
                            class="space-y-4">
                            @csrf

                            <div class="space-y-1">
                                <label class="block text-[11px] font-bold text-slate-700">Periode Bulan <span
                                        class="text-rose-500">*</span></label>
                                <input type="month" name="periode_bulan" value="{{ $periodeBulan }}" required
                                    class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden">
                            </div>

                            <div class="space-y-1">
                                <label class="block text-[11px] font-bold text-slate-700">Keputusan Validasi <span
                                        class="text-rose-500">*</span></label>
                                <select name="status_validasi" required
                                    class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden">
                                    <option value="{{ \App\Models\Assesment::VALIDASI_DISETUJUI }}">Setujui Semua
                                        (Tervalidasi)</option>
                                    <option value="{{ \App\Models\Assesment::VALIDASI_DITOLAK }}">Tolak Semua</option>
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label class="block text-[11px] font-bold text-slate-700">Catatan Validasi <span
                                        class="text-slate-400 font-normal">(opsional)</span></label>
                                <textarea name="catatan_validasi" rows="3" placeholder="Tambahkan catatan validasi bulanan..."
                                    class="w-full px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs outline-hidden resize-none"></textarea>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                                <button type="button" @click="validasiSemuaOpen = false"
                                    class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">
                                    Batal
                                </button>
                                <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow-md shadow-teal-600/20">
                                    Validasi Semua Sekbid
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
        <script>
            $(function() {
                $('#tabelPenilaian').DataTable({
                    paging: false,
                    searching: true,
                    ordering: true,
                    info: false,
                    autoWidth: false,
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.8/i18n/id-ID.json'
                    },
                });
            });
        </script>
    @endpush

@endsection
