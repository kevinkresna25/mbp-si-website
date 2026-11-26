<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'google_id', 'avatar', 'roles', 'sembunyikan_nama'])]
#[Hidden(['remember_token'])]
class User extends Authenticatable implements FilamentUser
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
        'sembunyikan_nama' => false,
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
            'sembunyikan_nama' => 'boolean',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? Str::lower($value) : null,
        );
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
        return $this->isPengurus();
    }

    /**
     * @return HasOne<Jamaah, $this>
     */
    public function jamaah(): HasOne
    {
        return $this->hasOne(Jamaah::class, 'user_id');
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
