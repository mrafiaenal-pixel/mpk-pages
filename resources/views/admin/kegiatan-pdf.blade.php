<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Kegiatan OSIS / {{ $site->singkatan }}</title>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 10px; color: #334155; }
        h1 { font-size: 16px; margin: 0 0 4px 0; color: #0f172a; }
        .subtitle { font-size: 9px; color: #64748b; margin-bottom: 12px; }
        .meta { font-size: 8.5px; color: #64748b; margin-bottom: 10px; }
        .meta span { margin-right: 16px; }
        .ringkasan { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin: 0 -4px 12px; }
        .ringkasan td { width: 20%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 7px 8px; background: #f8fafc; }
        .ringkasan .label { font-size: 7.5px; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.4px; }
        .ringkasan .angka { font-size: 15px; font-weight: 800; color: #0f172a; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .data th, .data td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; font-size: 8.5px; vertical-align: top; }
        .data thead { background: #f1f5f9; color: #475569; }
        .data thead th { font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; font-size: 7.5px; }
        .data tr:nth-child(even) td { background: #f8fafc; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 10px; font-size: 7px; font-weight: 700; }
        .badge-rencana { background: #dbeafe; color: #1d4ed8; }
        .badge-berjalan { background: #dcfce7; color: #166534; }
        .badge-terlaksana { background: #ccfbf1; color: #115e59; }
        .badge-batal { background: #ffe4e6; color: #9d174d; }
    </style>
</head>
<body>
    @php
        $statusLabel = 'Semua Status';
        if ($statusFilter !== '') {
            $statusLabel = array_key_exists($statusFilter, \App\Services\WorkProgramStatus::LABELS)
                ? \App\Services\WorkProgramStatus::groupLabel($statusFilter)
                : \App\Services\WorkProgramStatus::label($statusFilter);
        }

        $kartu = [
            'total' => 'Total Kegiatan',
            'rencana' => 'Rencana',
            'berjalan' => 'Berjalan',
            'terlaksana' => 'Terlaksana',
            'batal' => 'Batal',
        ];
    @endphp

    <h1>Laporan Kegiatan OSIS / {{ $site->singkatan }}</h1>
    <p class="subtitle">Daftar program kerja yang tercatat di sistem &middot; Dibuat pada {{ $generatedAt }}</p>

    <div class="meta">
        <span><strong>Status:</strong> {{ $statusLabel }}</span>
        <span><strong>Pencarian:</strong> {{ $search !== '' ? $search : '-' }}</span>
        <span><strong>Jumlah Baris:</strong> {{ $kegiatans->count() }}</span>
    </div>

    <table class="ringkasan">
        <tr>
            @foreach ($kartu as $kunci => $judul)
                <td>
                    <div class="label">{{ $judul }}</div>
                    <div class="angka">{{ $statistik[$kunci] ?? 0 }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:5%">ID</th>
                <th style="width:25%">Nama Kegiatan</th>
                <th style="width:38%">Deskripsi</th>
                <th style="width:14%">Status</th>
                <th style="width:18%">Dibuat</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kegiatans as $row)
                @php
                    $grup = \App\Services\WorkProgramStatus::groupOf($row->status_progja);
                @endphp
                <tr>
                    <td>#{{ $row->id }}</td>
                    <td>{{ $row->nama_progja }}</td>
                    <td>{{ $row->deskripsi_progja ? \Illuminate\Support\Str::limit($row->deskripsi_progja, 160) : '-' }}</td>
                    <td><span class="badge badge-{{ $grup }}">{{ \App\Services\WorkProgramStatus::label($row->status_progja) }}</span></td>
                    <td>{{ $row->created_at?->format('d M Y H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center">Tidak ada kegiatan yang cocok dengan filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
