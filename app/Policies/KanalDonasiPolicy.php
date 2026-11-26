<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\KanalDonasi;
use App\Models\User;
use Illuminate\Auth\Access\Response;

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

    public function delete(User $user, KanalDonasi $kanalDonasi): bool|Response
    {
        if (! $user->hasRole(Role::Bendahara)) {
            return false;
        }

        if ($kanalDonasi->isDipakai()) {
            return Response::deny('Sudah dipakai di Konfirmasi Donasi. Nonaktifkan lewat Ubah.');
        }

        return true;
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
