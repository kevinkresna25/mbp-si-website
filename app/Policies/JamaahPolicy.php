<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Jamaah;
use App\Models\User;

class JamaahPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::DataJamaah) || $user->hasRole(Role::Pimpinan);
    }

    public function view(User $user, Jamaah $jamaah): bool
    {
        return $user->hasRole(Role::DataJamaah) || $user->hasRole(Role::Pimpinan);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::DataJamaah);
    }

    public function update(User $user, Jamaah $jamaah): bool
    {
        return $user->hasRole(Role::DataJamaah);
    }

    public function delete(User $user, Jamaah $jamaah): bool
    {
        return $user->hasRole(Role::DataJamaah);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function gabungkan(User $user): bool
    {
        return $user->hasRole(Role::DataJamaah);
    }
}
