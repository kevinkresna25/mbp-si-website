<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Support\Qris\BsiTiruan;
use App\Support\Qris\GerbangQris;
use App\Support\Qris\QrisStatisMasjid;
use Carbon\Carbon;
use Carbon\Translator;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Tables\Table;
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

        // Hari Minggu ditulis "Ahad" di seluruh situs, juga dalam singkatan. Translator global (locale aplikasi) dan
        // translator per-locale (->locale('id')) adalah objek berbeda, jadi keduanya diisi.
        $hari = [
            'weekdays' => ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
            'weekdays_short' => ['Ahad', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
        ];
        Carbon::getTranslator()->setMessages('id', $hari);
        Translator::get('id')->setMessages('id', $hari);

        Select::configureUsing(fn (Select $select): Select => $select->placeholder(fn (Select $s): string => 'Pilih '.Str::lower((string) $s->getLabel())));

        Table::configureUsing(function (Table $table): void {
            $table->filtersTriggerAction(
                fn (Action $action): Action => $action->extraAttributes(
                    fn (): array => $table->getActiveFiltersCount() === 0
                        ? ['data-dsb-filter-kosong' => 'true']
                        : [],
                    merge: true,
                ),
            );
        });
    }
}
