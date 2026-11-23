<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('mbp:admin {email : Alamat email akun Google yang akan diberi Peran Admin}')]
#[Description('Memberikan Peran Admin ke akun berdasarkan email untuk pemulihan akses')]
class GrantAdmin extends Command
{
    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Email tidak valid.');

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->name = Str::before($email, '@');
        }

        if (! $user->hasRole(Role::Admin)) {
            $user->roles = collect($user->roles ?? [])
                ->push(Role::Admin)
                ->unique(fn (Role $role): string => $role->value)
                ->values();

            $user->save();
        }

        $this->info("Admin diberikan ke {$email}.");

        return self::SUCCESS;
    }
}
