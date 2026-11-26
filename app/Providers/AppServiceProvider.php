<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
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
