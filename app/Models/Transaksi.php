<?php

namespace App\Models;

use App\Enums\Arah;
use App\Enums\JenisTransaksi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tanggal',
    'jenis',
    'arah',
    'dana_id',
    'rekening_id',
    'kategori_id',
    'nominal',
    'keterangan',
    'bukti',
    'pasangan_id',
    'rujukan_id',
    'dibuat_oleh',
    'dibatalkan_at',
    'dibatalkan_oleh',
    'alasan_batal',
])]
class Transaksi extends Model
{
    protected $table = 'transaksi';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'immutable_date',
            'jenis' => JenisTransaksi::class,
            'arah' => Arah::class,
            'nominal' => 'integer',
            'dibatalkan_at' => 'datetime',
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
     * @return BelongsTo<Rekening, $this>
     */
    public function rekening(): BelongsTo
    {
        return $this->belongsTo(Rekening::class, 'rekening_id');
    }

    /**
     * @return BelongsTo<Kategori, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function pasangan(): BelongsTo
    {
        return $this->belongsTo(self::class, 'pasangan_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function rujukan(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rujukan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function berlaku(Builder $query): void
    {
        $query->whereNull('dibatalkan_at');
    }

    public function isDibatalkan(): bool
    {
        return $this->dibatalkan_at !== null;
    }
}
