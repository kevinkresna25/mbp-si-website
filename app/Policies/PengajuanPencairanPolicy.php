<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\PengajuanPencairan;
use App\Models\User;

class PengajuanPencairanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, PengajuanPencairan $pengajuan): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function putuskan(User $user, PengajuanPencairan $pengajuan): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PengajuanPencairan $pengajuan): bool
    {
        return false;
    }

    public function delete(User $user, PengajuanPencairan $pengajuan): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
