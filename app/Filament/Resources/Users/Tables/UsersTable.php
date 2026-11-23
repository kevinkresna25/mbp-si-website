<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\Role;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar')
                    ->label('Avatar')
                    ->circular(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('roles')
                    ->label('Peran')
                    ->badge()
                    ->state(fn (User $record): array => $record->roles
                        ->map(fn (Role $role): string => $role->label())
                        ->all()),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->label('Peran')
                    ->options(
                        collect(Role::cases())
                            ->mapWithKeys(fn (Role $role): array => [$role->value => $role->label()])
                            ->all(),
                    )
                    ->query(function (Builder $query, array $data): Builder {
                        $role = $data['value'] ?? null;

                        if (blank($role)) {
                            return $query;
                        }

                        return $query->whereJsonContains('roles', $role);
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
