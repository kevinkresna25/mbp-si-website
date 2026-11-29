<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\SumbanganRelawan;
use App\Models\User;

class SumbanganRelawanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, SumbanganRelawan $sumbangan): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function ganti(User $user, SumbanganRelawan $sumbangan): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function lepas(User $user, SumbanganRelawan $sumbangan): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SumbanganRelawan $sumbangan): bool
    {
        return false;
    }

    public function delete(User $user, SumbanganRelawan $sumbangan): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
