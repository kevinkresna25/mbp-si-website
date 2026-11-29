<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\KlaimRelawan;
use App\Models\User;

class KlaimRelawanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, KlaimRelawan $klaim): bool
    {
        if ($user->bisaLihatKeuangan()) {
            return true;
        }

        return $klaim->relawan?->user_id === $user->id;
    }

    public function putuskan(User $user, KlaimRelawan $klaim): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, KlaimRelawan $klaim): bool
    {
        return false;
    }

    public function delete(User $user, KlaimRelawan $klaim): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
