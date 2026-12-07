<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'google_id', 'avatar', 'roles'])]
#[Hidden(['remember_token'])]
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'roles' => '[]',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'roles' => AsEnumCollection::of(Role::class),
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? Str::lower($value) : null,
        );
    }

    /**
     * Nama tampilan pengguna: Nama Lengkap dari Data Diri bila terisi, selain itu nama akun Google.
     *
     * @return Attribute<string, never>
     */
    protected function namaLengkap(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $namaJamaah = $this->jamaah?->nama;

                return filled($namaJamaah) ? trim((string) $namaJamaah) : (string) $this->name;
            },
        );
    }

    /**
     * Mencari pengguna berdasarkan nama akun Google atau nama lengkap Jamaah.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function cariNamaLengkap(Builder $query, string $search): void
    {
        $cari = trim($search);
        if ($cari === '') {
            return;
        }

        $pola = '%'.Str::lower($cari).'%';

        $query->where(function (Builder $sub) use ($pola): void {
            $sub->whereRaw('LOWER(name) LIKE ?', [$pola])
                ->orWhereHas('jamaah', fn (Builder $jamaahQuery): Builder => $jamaahQuery->whereRaw('LOWER(nama) LIKE ?', [$pola]));
        });
    }

    public function hasRole(Role $role): bool
    {
        return $this->roles?->contains(fn (Role $assigned): bool => $assigned === $role) ?? false;
    }

    public function isPengurus(): bool
    {
        return $this->roles?->isNotEmpty() ?? false;
    }

    public function bisaLihatKeuangan(): bool
    {
        return $this->hasRole(Role::Bendahara)
            || $this->hasRole(Role::StafKeuangan)
            || $this->hasRole(Role::Pimpinan);
    }

    public function bisaInputKeuangan(): bool
    {
        return $this->hasRole(Role::Bendahara)
            || $this->hasRole(Role::StafKeuangan);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function getFilamentName(): string
    {
        return $this->nama_lengkap;
    }

    public function inisial(): string
    {
        $nama = trim($this->getFilamentName());

        return collect(preg_split('/\s+/u', $nama, -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(function (string $kata): ?string {
                if (preg_match('/[\p{L}\p{N}]\p{M}*/u', $kata, $cocok) !== 1) {
                    return null;
                }

                return Str::upper($cocok[0]);
            })
            ->filter(fn (?string $huruf): bool => $huruf !== null)
            ->take(2)
            ->implode('');
    }

    /**
     * @return HasOne<Jamaah, $this>
     */
    public function jamaah(): HasOne
    {
        return $this->hasOne(Jamaah::class, 'user_id');
    }

    /**
     * @return HasOne<Relawan, $this>
     */
    public function relawan(): HasOne
    {
        return $this->hasOne(Relawan::class, 'user_id');
    }

    public function dataDiriLengkap(): bool
    {
        if ($this->getKey() === null) {
            return false;
        }

        return $this->jamaah()->first()?->dataDiriLengkap() ?? false;
    }

    /**
     * @return HasMany<KonfirmasiDonasi, $this>
     */
    public function konfirmasiDonasi(): HasMany
    {
        return $this->hasMany(KonfirmasiDonasi::class, 'user_id');
    }

    /**
     * @return HasMany<SedekahQris, $this>
     */
    public function sedekahQris(): HasMany
    {
        return $this->hasMany(SedekahQris::class, 'user_id');
    }
}
