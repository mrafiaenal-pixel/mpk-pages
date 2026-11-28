<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkProgramRequest;
use App\Models\WorkProgram;
use App\Services\SiteSettings;
use App\Services\WorkProgramStatus;
use Barryvdh\DomPDF\PDF as Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkProgramController extends Controller
{
    public function __construct(private readonly SiteSettings $site) {}

    /**
     * Daftar kegiatan OSIS / organisasi dengan filter dan pencarian.
     */
    public function index(Request $request)
    {
        $filters = $this->validateFilters($request);
        $query = $this->buildQuery($filters);

        return view('admin.kegiatan', [
            'kegiatans' => $query->paginate(10)->withQueryString(),
            'statistik' => WorkProgramStatus::ringkasan(WorkProgram::query()),
            'statusLabels' => WorkProgramStatus::LABELS,
            'statusFilter' => $filters['status'],
            'search' => $filters['q'],
        ]);
    }

    /**
     * Simpan kegiatan OSIS / organisasi baru.
     */
    public function store(StoreWorkProgramRequest $request)
    {
        WorkProgram::create($request->validated());

        return redirect()->route('admin.kegiatan')
            ->with('success', 'Kegiatan OSIS / '.$this->site->singkatan.' berhasil ditambahkan.');
    }

    /**
     * Perbarui kegiatan OSIS / organisasi.
     */
    public function update(StoreWorkProgramRequest $request, WorkProgram $kegiatan)
    {
        $kegiatan->update($request->validated());

        return redirect()->route('admin.kegiatan')
            ->with('success', 'Kegiatan OSIS / '.$this->site->singkatan.' berhasil diperbarui.');
    }

    /**
     * Hapus kegiatan OSIS / organisasi.
     */
    public function destroy(Request $request, WorkProgram $kegiatan)
    {
        $filters = $this->validateFilters($request);
        $kegiatan->delete();

        $params = array_filter([
            'q' => $filters['q'],
            'status' => $filters['status'],
            'page' => $request->input('page'),
        ], fn ($value): bool => $value !== null && $value !== '');

        return redirect()->route('admin.kegiatan', $params)
            ->with('success', 'Kegiatan OSIS / '.$this->site->singkatan.' berhasil dihapus.');
    }

    /**
     * Export daftar kegiatan ke CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $rows = $this->buildQuery($this->validateFilters($request))->get();
        $namaBerkas = $this->namaBerkas('csv');

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'wb');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID', 'Nama Kegiatan', 'Deskripsi', 'Status', 'Dibuat Pada',
            ], ';');

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->id,
                    $row->nama_progja,
                    $row->deskripsi_progja,
                    $row->status_progja,
                    $row->created_at?->format('Y-m-d H:i'),
                ], ';');
            }

            fclose($handle);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Export daftar kegiatan ke PDF (tata letak rapi).
     */
    public function exportPdf(Request $request)
    {
        $filters = $this->validateFilters($request);
        $query = $this->buildQuery($filters);
        $rows = $query->get();

        $pdf = app(Pdf::class)
            ->loadView('admin.kegiatan-pdf', [
                'kegiatans' => $rows,
                'statistik' => WorkProgramStatus::ringkasan($query),
                'statusFilter' => $filters['status'],
                'search' => $filters['q'],
                'generatedAt' => now()->translatedFormat('d M Y, H:i'),
            ])
            ->setPaper('A4', 'portrait');

        return $pdf->download($this->namaBerkas('pdf'));
    }

    /**
     * @param  array{status: string, q: string}  $filters
     * @return Builder<WorkProgram>
     */
    private function buildQuery(array $filters): Builder
    {
        $query = WorkProgram::query()->latest('id');

        WorkProgramStatus::applyStatusFilter($query, $filters['status']);
        WorkProgramStatus::applySearch($query, $filters['q']);

        return $query;
    }

    /**
     * @return array{status: string, q: string}
     */
    private function validateFilters(Request $request): array
    {
        $validated = $request->validate([
            'status' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(array_merge([''], WorkProgramStatus::groups(), WorkProgramStatus::statuses())),
            ],
            'q' => ['sometimes', 'nullable', 'string', 'max:200'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        return [
            'status' => $validated['status'] ?? '',
            'q' => trim((string) ($validated['q'] ?? '')),
        ];
    }

    private function namaBerkas(string $ekstensi): string
    {
        return 'kegiatan-osis-'.Str::slug($this->site->singkatan).'-'.now()->format('Ymd-His').'.'.$ekstensi;
    }
}
