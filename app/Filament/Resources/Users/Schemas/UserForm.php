<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Role;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->disabled(),
                TextInput::make('email')
                    ->label('Email')
                    ->disabled(),
                CheckboxList::make('roles')
                    ->label('Peran')
                    ->options(Role::options())
                    ->descriptions(Role::descriptions())
                    ->formatStateUsing(fn (mixed $state): array => collect($state)
                        ->map(fn (Role|string $role): string => $role instanceof Role ? $role->value : (string) $role)
                        ->all())
                    ->columns([
                        'default' => 1,
                        'md' => 2,
                    ]),
            ]);
    }
}
