<?php

namespace App\Models;

use App\Enums\JalurSumbangan;
use App\Enums\StatusSumbanganRelawan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'relawan_id',
    'transaksi_id',
    'nominal',
    'hak',
    'jalur',
    'status',
    'dicatat_oleh',
    'dijawab_at',
])]
class SumbanganRelawan extends Model
{
    protected $table = 'sumbangan_relawan';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => StatusSumbanganRelawan::Menunggu->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'hak' => 'integer',
            'jalur' => JalurSumbangan::class,
            'status' => StatusSumbanganRelawan::class,
            'dijawab_at' => 'immutable_datetime',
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
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
