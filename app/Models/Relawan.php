<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nomor',
    'user_id',
    'aktif',
    'diverifikasi_at',
    'diverifikasi_oleh',
])]
class Relawan extends Model
{
    protected $table = 'relawan';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'aktif' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nomor' => 'integer',
            'aktif' => 'boolean',
            'diverifikasi_at' => 'immutable_datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function terverifikasi(Builder $query): void
    {
        $query->whereNotNull('diverifikasi_at');
    }

    public function isDraf(): bool
    {
        return $this->diverifikasi_at === null;
    }

    public function kode(): string
    {
        return str_pad((string) $this->nomor, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * @return HasMany<SumbanganRelawan, $this>
     */
    public function sumbangan(): HasMany
    {
        return $this->hasMany(SumbanganRelawan::class, 'relawan_id');
    }

    /**
     * @return HasMany<KlaimRelawan, $this>
     */
    public function klaim(): HasMany
    {
        return $this->hasMany(KlaimRelawan::class, 'relawan_id');
    }

    /**
     * @return HasMany<PengajuanPencairan, $this>
     */
    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanPencairan::class, 'relawan_id');
    }
}
