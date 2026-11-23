<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Rekening;
use App\Models\User;

class RekeningPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, Rekening $rekening): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function update(User $user, Rekening $rekening): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function delete(User $user, Rekening $rekening): bool
    {
        return $user->hasRole(Role::Bendahara)
            && ! $rekening->isDipakai();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
