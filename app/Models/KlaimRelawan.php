<?php

namespace App\Models;

use App\Enums\StatusPengajuan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'relawan_id',
    'tanggal',
    'nominal',
    'bukti',
    'catatan',
    'status',
    'alasan_tolak',
    'sumbangan_relawan_id',
    'diputuskan_oleh',
    'diputuskan_at',
])]
class KlaimRelawan extends Model
{
    protected $table = 'klaim_relawan';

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
            'tanggal' => 'immutable_date',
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
     * @return BelongsTo<SumbanganRelawan, $this>
     */
    public function sumbangan(): BelongsTo
    {
        return $this->belongsTo(SumbanganRelawan::class, 'sumbangan_relawan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }
}
