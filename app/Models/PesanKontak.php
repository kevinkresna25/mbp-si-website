<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Facades\Gate;

#[Fillable([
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
