<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Unit;
use App\Models\User;

class UnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Sekretariat)
            || $user->hasRole(Role::Pimpinan);
    }

    public function view(User $user, Unit $unit): bool
    {
        return $user->hasRole(Role::Sekretariat)
            || $user->hasRole(Role::Pimpinan);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Sekretariat);
    }

    public function update(User $user, Unit $unit): bool
    {
        return $user->hasRole(Role::Sekretariat);
    }

    public function delete(User $user, Unit $unit): bool
    {
        return $user->hasRole(Role::Sekretariat);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function ubahPeriode(User $user): bool
    {
        return $user->hasRole(Role::Sekretariat);
    }
}
