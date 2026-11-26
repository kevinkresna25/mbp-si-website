<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Support\Qris\BsiTiruan;
use App\Support\Qris\GerbangQris;
use App\Support\Qris\QrisStatisMasjid;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(GerbangQris::class, fn (): GerbangQris => match (config('qris.gerbang')) {
            'tiruan' => $this->app->make(BsiTiruan::class),
            'statis' => $this->app->make(QrisStatisMasjid::class),
            default => throw new InvalidArgumentException('Gerbang QRIS tidak dikenal.'),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('ubahProfilMasjid', fn (User $user): bool => $user->hasRole(Role::Sekretariat));

        Select::configureUsing(fn (Select $select): Select => $select->placeholder(fn (Select $s): string => 'Pilih '.Str::lower((string) $s->getLabel())));
    }
}
