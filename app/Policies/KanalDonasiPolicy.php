<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\KanalDonasi;
use App\Models\User;

class KanalDonasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, KanalDonasi $kanalDonasi): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function update(User $user, KanalDonasi $kanalDonasi): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function delete(User $user, KanalDonasi $kanalDonasi): bool
    {
        return $user->hasRole(Role::Bendahara)
            && ! $kanalDonasi->isDipakai();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
