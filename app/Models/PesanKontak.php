<?php

namespace App\Models;

use App\Exceptions\DonasiException;
use App\Support\DataJamaah;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Gate;

#[Fillable([
    'user_id',
    'nama',
    'kontak',
    'pesan',
    'dibaca_pada',
])]
class PesanKontak extends Model
{
    use Prunable;

    protected $table = 'pesan_kontak';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'immutable_datetime',
        ];
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now('Asia/Jakarta')->subYear());
    }

    public function sudahDibaca(): bool
    {
        return $this->dibaca_pada !== null;
    }

    /**
     * Mengembalikan tautan mailto: atau https://wa.me/ untuk membalas pesan, atau null bila kontak tidak dikenali.
     */
    public function tautanBalas(): ?string
    {
        $kontak = trim((string) $this->kontak);
        if ($kontak === '') {
            return null;
        }

        if (filter_var($kontak, FILTER_VALIDATE_EMAIL) !== false) {
            // Kontak dari form publik: tanda ini bisa menyisipkan cc/body ke tautan mailto.
            return strpbrk($kontak, '?&%=#') === false ? 'mailto:'.$kontak : null;
        }

        try {
            $wa = app(DataJamaah::class)->normalisasiWa($kontak);
        } catch (DonasiException) {
            return null;
        }

        if ($wa === null) {
            return null;
        }

        $digit = preg_replace('/[^0-9]+/', '', $wa);

        return is_string($digit) && $digit !== '' ? 'https://wa.me/'.$digit : null;
    }

    /**
     * Menandai pesan sudah dibaca saat dibuka oleh Sekretariat untuk pertama kali.
     */
    public function tandaiDibaca(User $oleh): void
    {
        Gate::forUser($oleh)->authorize('tandaiDibaca', $this);

        if ($this->dibaca_pada !== null) {
            return;
        }

        $this->forceFill([
            'dibaca_pada' => now('Asia/Jakarta'),
        ])->save();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function belumDibaca(Builder $query): void
    {
        $query->whereNull('dibaca_pada');
    }
}
