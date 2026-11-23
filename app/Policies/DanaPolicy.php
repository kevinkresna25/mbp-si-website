<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Dana;
use App\Models\User;

class DanaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, Dana $dana): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function update(User $user, Dana $dana): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function delete(User $user, Dana $dana): bool
    {
        return $user->hasRole(Role::Bendahara)
            && ! $dana->isBawaan()
            && ! $dana->isDipakai();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
