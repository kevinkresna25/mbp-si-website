<?php

namespace App\Policies;

use App\Models\SedekahQris;
use App\Models\User;

class SedekahQrisPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, SedekahQris $sedekahQris): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SedekahQris $sedekahQris): bool
    {
        return false;
    }

    public function delete(User $user, SedekahQris $sedekahQris): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
