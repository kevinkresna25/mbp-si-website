<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\Role;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function beforeSave(): void
    {
        $record = $this->getRecord();
        $currentUser = auth()->user();

        if (! $record instanceof User || ! $currentUser instanceof User || ! $record->is($currentUser)) {
            return;
        }

        if (! $record->hasRole(Role::Admin)) {
            return;
        }

        $submittedRoles = collect($this->data['roles'] ?? [])
            ->map(fn (Role|string $role): string => $role instanceof Role ? $role->value : (string) $role)
            ->all();

        if (! in_array(Role::Admin->value, $submittedRoles, true)) {
            Notification::make()
                ->danger()
                ->title('Anda tidak bisa mencabut Peran Admin dari akun sendiri.')
                ->send();

            $this->halt();
        }
    }
}
