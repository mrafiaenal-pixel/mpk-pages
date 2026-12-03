<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToThrough;

#[Fillable([
    'id_anggota_sekbid',
    'id_users',
    'id_aspek_penilaian',
    'status_validasi',
    'catatan_validasi',
    'id_users_validator',
    'validated_at',
])]
class Assesment extends Model
{
    use HasFactory;

    public const VALIDASI_MENUNGGU = 'menunggu';

    public const VALIDASI_DISETUJUI = 'disetujui';

    public const VALIDASI_DITOLAK = 'ditolak';

    /** @var array<string, string> */
    public const VALIDASI_LABELS = [
        self::VALIDASI_MENUNGGU => 'Menunggu Validasi',
        self::VALIDASI_DISETUJUI => 'Tervalidasi',
        self::VALIDASI_DITOLAK => 'Ditolak',
    ];

    protected $table = 'tr_penilaian';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_anggota_sekbid',
        'id_users',
        'id_aspek_penilaian',
        'status_validasi',
        'catatan_validasi',
        'id_users_validator',
        'validated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'validated_at' => 'datetime',
        ];
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_users_validator', 'id_users');
    }

    public function validasiLabel(): string
    {
        return self::VALIDASI_LABELS[$this->status_validasi ?? self::VALIDASI_MENUNGGU] ?? 'Menunggu Validasi';
    }

    public function divisionMember(): BelongsTo
    {
        return $this->belongsTo(DivisionMember::class, 'id_anggota_sekbid', 'id');
    }

    public function anggotaSekbid(): BelongsTo
    {
        return $this->divisionMember();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_users', 'id_users');
    }

    public function aspect(): BelongsTo
    {
        return $this->belongsTo(AssesmentAspect::class, 'id_aspek_penilaian', 'id');
    }

    public function aspekPenilaian(): BelongsTo
    {
        return $this->aspect();
    }

    public function division(): BelongsToThrough
    {
        return $this->belongsToThrough(
            Division::class,
            DivisionMember::class,
            'id_sekbid',
            'id',
            'id_anggota_sekbid',
            'id'
        );
    }

    /**
     * Batasi query pada divisi yang boleh diakses pengguna. Penilai dengan
     * penugasan divisi hanya melihat penilaian pada divisi-divisi tersebut.
     *
     * @param  Builder<Assesment>  $query
     * @return Builder<Assesment>
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user === null || ! $user->isDivisionScoped()) {
            return $query;
        }

        return $query->whereHas(
            'divisionMember',
            fn (Builder $member) => $member->whereIn('id_sekbid', $user->accessibleDivisionIds())
        );
    }
}
