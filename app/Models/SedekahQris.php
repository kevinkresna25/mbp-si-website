<?php

namespace App\Models;

use App\Enums\StatusSedekahQris;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'referensi',
    'user_id',
    'dana_id',
    'nominal',
    'qr_content',
    'status',
    'sembunyikan_nama',
    'kedaluwarsa_at',
    'lunas_at',
    'sumber_lunas',
    'transaksi_id',
])]
class SedekahQris extends Model
{
    private const string TIMEZONE = 'Asia/Jakarta';

    protected $table = 'sedekah_qris';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => StatusSedekahQris::Menunggu->value,
        'sembunyikan_nama' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'status' => StatusSedekahQris::class,
            'sembunyikan_nama' => 'boolean',
            'kedaluwarsa_at' => 'immutable_datetime',
            'lunas_at' => 'immutable_datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'referensi';
    }

    /**
     * Normalisasi waktu yang disimpan ke Asia/Jakarta agar kueri batas tanggal WIB selalu konsisten.
     */
    public function fromDateTime(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        return $this->asDateTime($value)
            ->setTimezone(self::TIMEZONE)
            ->format($this->getDateFormat());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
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

    public function kedaluwarsa(): bool
    {
        return $this->status === StatusSedekahQris::Menunggu
            && $this->kedaluwarsa_at !== null
            && $this->kedaluwarsa_at->lessThanOrEqualTo(now(self::TIMEZONE));
    }

    public function statusTampil(): string
    {
        if ($this->kedaluwarsa()) {
            return 'Kedaluwarsa';
        }

        return $this->status->label();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lunasAntara(Builder $query, CarbonImmutable $mulai, CarbonImmutable $sampai): void
    {
        $awal = $mulai->setTimezone(self::TIMEZONE)->startOfDay();
        $akhirEksklusif = $sampai->setTimezone(self::TIMEZONE)->addDay()->startOfDay();

        $query
            ->where('status', StatusSedekahQris::Lunas)
            ->where('lunas_at', '>=', $awal->format('Y-m-d H:i:s'))
            ->where('lunas_at', '<', $akhirEksklusif->format('Y-m-d H:i:s'));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lunasPadaBulan(Builder $query, int $tahun, int $bulan): void
    {
        $awal = CarbonImmutable::create($tahun, $bulan, 1, 0, 0, 0, self::TIMEZONE);
        $akhir = $awal->endOfMonth();

        $this->lunasAntara($query, $awal, $akhir);
    }
}
