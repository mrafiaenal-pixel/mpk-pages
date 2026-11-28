<?php

namespace App\Services;

use App\Models\WorkProgram;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pemetaan status program kerja ke kelompok ringkasan yang dipakai bersama
 * oleh tabel admin, ekspor CSV/PDF, dan beranda publik.
 */
class WorkProgramStatus
{
    /**
     * Status mentah dikelompokkan menjadi lima kategori ringkasan.
     *
     * @var array<string, list<string>>
     */
    public const GROUPS = [
        'rencana' => ['rencana', 'belum_terlaksana'],
        'berjalan' => ['berjalan', 'sedang_berjalan'],
        'terlaksana' => ['terlaksana', 'selesai'],
        'batal' => ['batal'],
    ];

    /**
     * @var array<string, string>
     */
    public const LABELS = [
        'rencana' => 'Rencana',
        'berjalan' => 'Berjalan',
        'terlaksana' => 'Terlaksana',
        'batal' => 'Batal',
    ];

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::GROUPS))));
    }

    /**
     * @return list<string>
     */
    public static function groups(): array
    {
        return array_keys(self::GROUPS);
    }

    public static function isValidFilter(?string $status): bool
    {
        if ($status === null || $status === '') {
            return true;
        }

        return array_key_exists($status, self::GROUPS) || in_array($status, self::statuses(), true);
    }

    /**
     * @return list<string>|null
     */
    public static function statusesFor(?string $status): ?array
    {
        if ($status === null || $status === '') {
            return null;
        }

        if (isset(self::GROUPS[$status])) {
            return self::GROUPS[$status];
        }

        return in_array($status, self::statuses(), true) ? [$status] : null;
    }

    public static function groupOf(string $status): string
    {
        foreach (self::GROUPS as $group => $statuses) {
            if (in_array($status, $statuses, true)) {
                return $group;
            }
        }

        return 'batal';
    }

    public static function label(string $status): string
    {
        return self::groupLabel(self::groupOf($status));
    }

    public static function groupLabel(string $group): string
    {
        return self::LABELS[$group] ?? ucfirst(str_replace('_', ' ', $group));
    }

    /**
     * @param  Builder<WorkProgram>  $query
     * @return Builder<WorkProgram>
     */
    public static function applyStatusFilter(Builder $query, ?string $status): Builder
    {
        $statuses = self::statusesFor($status);

        if ($statuses === null) {
            return $query;
        }

        return $query->whereIn('status_progja', $statuses);
    }

    /**
     * @param  Builder<WorkProgram>  $query
     * @return Builder<WorkProgram>
     */
    public static function applySearch(Builder $query, string $search): Builder
    {
        $search = trim($search);

        if ($search === '') {
            return $query;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

        return $query->where(function (Builder $inner) use ($like): void {
            $inner->whereRaw("(nama_progja LIKE ? ESCAPE '\\' OR deskripsi_progja LIKE ? ESCAPE '\\')", [$like, $like]);
        });
    }

    /**
     * @param  Builder<WorkProgram>  $query
     * @return array<string, int>
     */
    public static function ringkasan(Builder $query): array
    {
        $ringkasan = ['total' => (clone $query)->count()];

        foreach (self::GROUPS as $group => $statuses) {
            $ringkasan[$group] = (clone $query)->whereIn('status_progja', $statuses)->count();
        }

        return $ringkasan;
    }
}
