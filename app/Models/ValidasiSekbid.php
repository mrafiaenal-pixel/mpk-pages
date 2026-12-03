<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ValidasiSekbid extends Model
{
    use HasFactory;

    protected $table = 'tb_validasi_sekbid';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id_sekbid',
        'periode_bulan',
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

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'id_sekbid', 'id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_users_validator', 'id_users');
    }

    public function statusLabel(): string
    {
        return Assesment::VALIDASI_LABELS[$this->status_validasi] ?? ucfirst($this->status_validasi);
    }
}
