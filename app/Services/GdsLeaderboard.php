<?php

namespace App\Services;

use App\Models\Assesment;
use App\Models\ValidasiSekbid;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class GdsLeaderboard
{
    /**
     * Ambil Top 3 anggota terajin GDS untuk minggu aktif berdasarkan
     * penilaian keaktifan GDS yang sudah divalidasi oleh guru.
     *
     * @return array{
     *     periodeMulai: Carbon,
     *     periodeSelesai: Carbon,
     *     items: Collection<int, array{
     *         rank: int,
     *         nama_anggota: string,
     *         nama_sekbid: string,
     *         foto: ?string,
     *         total_poin: int,
     *         rata_poin: float,
     *         jumlah_hadir: int,
     *         jumlah_penilaian: int,
     *     }>
     * }
     */
    public static function topThree(?CarbonInterface $referenceDate = null): array
    {
        $now = $referenceDate ? Carbon::instance($referenceDate) : now();
        $periodeMulai = $now->copy()->startOfWeek();
        $periodeSelesai = $now->copy()->endOfWeek();

        $periodeBulanSet = collect([$periodeMulai->format('Y-m'), $periodeSelesai->format('Y-m')])->unique()->values();
        $sekbidTervalidasiGuru = ValidasiSekbid::query()
            ->whereIn('periode_bulan', $periodeBulanSet)
            ->where('status_validasi', Assesment::VALIDASI_DISETUJUI)
            ->whereHas('validator', function (Builder $query): void {
                $query->where('role', 'guru')
                    ->orWhere('role_tambahan', 'guru');
            })
            ->get(['id_sekbid', 'periode_bulan'])
            ->map(fn ($v): string => "{$v->id_sekbid}:{$v->periode_bulan}")
            ->all();

        $assessments = Assesment::query()
            ->whereHas('aspect', function (Builder $query) use ($periodeMulai, $periodeSelesai): void {
                $query->whereBetween('tanggal_penilaian', [$periodeMulai, $periodeSelesai]);
            })
            ->with(['divisionMember.division', 'aspect', 'validator'])
            ->get()
            ->filter(function (Assesment $item) use ($sekbidTervalidasiGuru): bool {
                $validatorIsGuru = $item->validator !== null && $item->validator->hasRole('guru');
                if ($item->status_validasi === Assesment::VALIDASI_DISETUJUI && $validatorIsGuru) {
                    return true;
                }

                $idSekbid = $item->divisionMember?->id_sekbid;
                $periode = $item->aspect?->tanggal_penilaian?->format('Y-m');

                return $idSekbid !== null && $periode !== null
                    && in_array("{$idSekbid}:{$periode}", $sekbidTervalidasiGuru, true);
            });

        $ranked = $assessments
            ->filter(fn (Assesment $item): bool => $item->divisionMember !== null && $item->aspect !== null)
            ->groupBy('id_anggota_sekbid')
            ->map(function (Collection $items): array {
                /** @var Assesment $first */
                $first = $items->first();
                $member = $first->divisionMember;

                $poinList = $items->map(
                    fn (Assesment $item): int => PenilaiSkor::poinAspek('keaktifan_gds', $item->aspect?->keaktifan_gds)
                );

                $jumlahHadir = $items->filter(
                    fn (Assesment $item): bool => $item->aspect?->keaktifan_gds === 'hadir'
                )->count();

                $jumlahPenilaian = $items->count();
                $totalPoin = (int) $poinList->sum();

                return [
                    'nama_anggota' => $member?->nama_anggota ?? '-',
                    'nama_sekbid' => $member?->division?->nama_sekbid ?? '-',
                    'foto' => $member?->foto,
                    'total_poin' => $totalPoin,
                    'rata_poin' => $jumlahPenilaian > 0 ? round($totalPoin / $jumlahPenilaian, 1) : 0.0,
                    'jumlah_hadir' => $jumlahHadir,
                    'jumlah_penilaian' => $jumlahPenilaian,
                ];
            })
            ->sort(function (array $a, array $b): int {
                return [$b['total_poin'], $b['jumlah_hadir'], $b['rata_poin'], $a['nama_anggota']]
                    <=> [$a['total_poin'], $a['jumlah_hadir'], $a['rata_poin'], $b['nama_anggota']];
            })
            ->take(3)
            ->values()
            ->map(function (array $item, int $index): array {
                $item['rank'] = $index + 1;

                return $item;
            });

        return [
            'periodeMulai' => $periodeMulai,
            'periodeSelesai' => $periodeSelesai,
            'items' => $ranked,
        ];
    }
}
