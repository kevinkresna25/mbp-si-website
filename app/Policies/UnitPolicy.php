<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Auth\Access\Response;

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

    public function delete(User $user, Unit $unit): bool|Response
    {
        if (! $user->hasRole(Role::Sekretariat)) {
            return false;
        }

        if ($unit->anak()->exists()) {
            return Response::deny('Masih ada Unit di bawahnya. Hapus atau pindahkan dulu.');
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $user->hasRole(Role::Sekretariat);
    }

    public function ubahPeriode(User $user): bool
    {
        return $user->hasRole(Role::Sekretariat);
    }
}
