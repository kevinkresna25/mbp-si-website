<?php

namespace App\Filament\Resources\Unit\Pages;

use App\Filament\Resources\Unit\UnitResource;
use App\Models\Unit;
use App\Models\User;
use App\Support\Struktur;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class ListUnit extends ListRecords
{
    protected static string $resource = UnitResource::class;

    public function getSubheading(): ?string
    {
        $periode = Struktur::periode();

        return $periode !== null ? "Periode: {$periode}" : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ubahPeriode')
                ->label('Ubah periode')
                ->icon('heroicon-o-calendar')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('ubahPeriode', Unit::class))
                ->authorize(fn (): bool => Gate::allows('ubahPeriode', Unit::class))
                ->fillForm(fn (): array => [
                    'periode' => Struktur::periode(),
                ])
                ->schema([
                    TextInput::make('periode')
                        ->label('Periode')
                        ->trim()
                        ->maxLength(40)
                        ->nullable()
                        ->helperText('Contoh: 2026–2029. Kosongkan untuk menghapus label periode.'),
                ])
                ->action(function (array $data, Action $action): void {
                    $user = auth()->user();

                    if (! $user instanceof User) {
                        $action->halt();

                        return;
                    }

                    try {
                        Struktur::simpanPeriode(
                            is_scalar($data['periode'] ?? null) ? (string) $data['periode'] : null,
                            $user,
                        );
                    } catch (DomainException|AuthorizationException $e) {
                        Notification::make()
                            ->danger()
                            ->title($e->getMessage())
                            ->send();

                        $action->halt();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Periode struktur organisasi disimpan.')
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
