<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Relawan;
use App\Models\User;

class RelawanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, Relawan $relawan): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function daftar(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function aturAktif(User $user, Relawan $relawan): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Relawan $relawan): bool
    {
        return false;
    }

    public function delete(User $user, Relawan $relawan): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
