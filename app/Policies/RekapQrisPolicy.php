<?php

namespace App\Policies;

use App\Models\RekapQris;
use App\Models\User;

class RekapQrisPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, RekapQris $rekapQris): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function rekap(User $user): bool
    {
        return $user->bisaInputKeuangan();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, RekapQris $rekapQris): bool
    {
        return false;
    }

    public function delete(User $user, RekapQris $rekapQris): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
