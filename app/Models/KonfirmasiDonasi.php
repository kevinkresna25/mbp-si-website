<?php

namespace App\Models;

use App\Enums\StatusKonfirmasi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'kanal_donasi_id',
    'nominal',
    'tanggal_transfer',
    'bukti',
    'catatan',
    'status',
    'alasan_tolak',
    'transaksi_id',
    'diverifikasi_oleh',
    'diverifikasi_at',
])]
class KonfirmasiDonasi extends Model
{
    protected $table = 'konfirmasi_donasi';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => StatusKonfirmasi::Menunggu->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'tanggal_transfer' => 'immutable_date',
            'status' => StatusKonfirmasi::class,
            'diverifikasi_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<KanalDonasi, $this>
     */
    public function kanal(): BelongsTo
    {
        return $this->belongsTo(KanalDonasi::class, 'kanal_donasi_id');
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
    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
