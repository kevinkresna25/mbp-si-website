<?php

namespace App\Models;

use App\Enums\StatusPengajuan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'relawan_id',
    'nominal',
    'status',
    'alasan_tolak',
    'transaksi_id',
    'diputuskan_oleh',
    'diputuskan_at',
])]
class PengajuanPencairan extends Model
{
    protected $table = 'pengajuan_pencairan';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => StatusPengajuan::Menunggu->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'status' => StatusPengajuan::class,
            'diputuskan_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Relawan, $this>
     */
    public function relawan(): BelongsTo
    {
        return $this->belongsTo(Relawan::class, 'relawan_id');
    }

    /**
     * @return BelongsTo<Transaksi, $this>
     */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }
}
