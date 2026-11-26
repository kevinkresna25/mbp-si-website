<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'mulai',
    'sampai',
    'total_aplikasi',
    'total_web',
    'sisa',
    'dana_id',
    'transaksi_id',
    'dibuat_oleh',
])]
class RekapQris extends Model
{
    protected $table = 'rekap_qris';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mulai' => 'immutable_date',
            'sampai' => 'immutable_date',
            'total_aplikasi' => 'integer',
            'total_web' => 'integer',
            'sisa' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Dana, $this>
     */
    public function dana(): BelongsTo
    {
        return $this->belongsTo(Dana::class, 'dana_id');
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
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
