<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'nama_pengirim',
    'judul_aspirasi',
    'deskripsi_aspirasi',
    'status_aspirasi',
    'id_users',
    'kode_kategori',
    'jenis_aspirasi',
    'tanggapan_mpk',
    'catatan_internal',
    'id_users_penangan',
])]
class Aspiration extends Model
{
    use HasFactory;

    public const JENIS_OSIS = 'osis';

    public const JENIS_SEKOLAH = 'sekolah';

    /** @var array<string, string> */
    public const JENIS_LABELS = [
        self::JENIS_OSIS => 'Aspirasi OSIS',
        self::JENIS_SEKOLAH => 'Aspirasi Sekolah',
    ];

    protected $table = 'tr_aspirasi';

    protected $primaryKey = 'id_aspirasi';

    // Mass assignable diatur lewat attribute #[Fillable] di atas class.

    public function jenisLabel(): string
    {
        return self::JENIS_LABELS[$this->jenis_aspirasi ?? self::JENIS_OSIS] ?? 'Aspirasi OSIS';
    }

    /**
     * Batasi query aspirasi sesuai peran pengguna:
     * - admin melihat semua jenis
     * - komb hanya melihat aspirasi OSIS
     * - guru hanya melihat aspirasi sekolah
     *
     * @param  Builder<Aspiration>  $query
     * @return Builder<Aspiration>
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user === null || $user->isAdmin()) {
            return $query;
        }

        $jenisList = $user->accessibleAspirasiJenis();

        if ($jenisList === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('jenis_aspirasi', $jenisList);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_users', 'id_users');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AspirationCategory::class, 'kode_kategori', 'kode_kategori');
    }

    public function kategori(): BelongsTo
    {
        return $this->category();
    }

    public function penangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_users_penangan', 'id_users');
    }
}
