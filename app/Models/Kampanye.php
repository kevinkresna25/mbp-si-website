<?php

namespace App\Models;

use App\Enums\Arah;
use App\Enums\JenisTransaksi;
use App\Enums\StatusKonfirmasi;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'judul',
    'keterangan',
    'dana_id',
    'target',
    'terkumpul_awal',
    'mulai',
    'selesai',
    'gambar',
    'urutan',
    'aktif',
])]
class Kampanye extends Model
{
    protected $table = 'kampanye';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'terkumpul_awal' => 0,
        'urutan' => 0,
        'aktif' => true,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $kampanye): void {
            if ($kampanye->urutan === null || $kampanye->urutan === 0) {
                $kampanye->urutan = ((int) static::query()->max('urutan')) + 1;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target' => 'integer',
            'terkumpul_awal' => 'integer',
            'mulai' => 'immutable_date',
            'selesai' => 'immutable_date',
            'urutan' => 'integer',
            'aktif' => 'boolean',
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function tampil(Builder $query): void
    {
        $hariIni = now()->toDateString();

        $query
            ->where('aktif', true)
            ->where('mulai', '<=', $hariIni)
            ->where(function (Builder $q) use ($hariIni): void {
                $q->whereNull('selesai')
                    ->orWhere('selesai', '>=', $hariIni);
            })
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function terkumpul(): int
    {
        $mulai = $this->mulai->format('Y-m-d');
        $akhir = ($this->selesai ?? now())->format('Y-m-d');

        $masuk = (int) Transaksi::berlaku()
            ->where('jenis', JenisTransaksi::Biasa)
            ->where('arah', Arah::Masuk)
            ->where('dana_id', $this->dana_id)
            ->where('tanggal', '>=', $mulai)
            ->where('tanggal', '<=', $akhir)
            ->sum('nominal');

        return (int) $this->terkumpul_awal + $masuk;
    }

    /** $terkumpul: hasil terkumpul() yang sudah dihitung, agar tidak menjumlah ulang. */
    public function tercapai(?int $terkumpul = null): bool
    {
        return ($terkumpul ?? $this->terkumpul()) >= $this->target;
    }

    public function persen(?int $terkumpul = null): int
    {
        if ($this->target <= 0) {
            return 0;
        }

        return min(100, (int) floor(($terkumpul ?? $this->terkumpul()) * 100 / $this->target));
    }

    /** Jumlah jamaah unik dari Sedekah QRIS lunas dan konfirmasi transfer diterima dalam rentang kampanye. */
    public function jumlahJamaah(): int
    {
        $mulai = $this->mulai->format('Y-m-d');
        $akhir = ($this->selesai ?? now('Asia/Jakarta'))->format('Y-m-d');
        $awalWaktu = CarbonImmutable::parse($mulai, 'Asia/Jakarta')->startOfDay();
        $akhirWaktu = CarbonImmutable::parse($akhir, 'Asia/Jakarta')->startOfDay();

        $qris = SedekahQris::query()
            ->lunasAntara($awalWaktu, $akhirWaktu)
            ->where('dana_id', $this->dana_id)
            ->select('user_id');

        $transfer = KonfirmasiDonasi::query()
            ->where('status', StatusKonfirmasi::Diterima)
            ->whereHas('kanal', fn (Builder $query): Builder => $query->where('dana_id', $this->dana_id))
            ->where('tanggal_transfer', '>=', $mulai)
            ->where('tanggal_transfer', '<=', $akhir)
            ->select('user_id');

        return DB::query()
            ->fromSub($qris->toBase()->union($transfer->toBase()), 'jamaah')
            ->count();
    }
}
