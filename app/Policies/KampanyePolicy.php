<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Kampanye;
use App\Models\User;

class KampanyePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, Kampanye $kampanye): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function update(User $user, Kampanye $kampanye): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function delete(User $user, Kampanye $kampanye): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }
}
