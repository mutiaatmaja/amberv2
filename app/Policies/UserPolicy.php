<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Akun admin hanya boleh diubah oleh sesama admin.
     */
    public function update(User $actor, User $target): bool
    {
        if ($actor->hasRole('admin')) {
            return true;
        }

        return $actor->hasRole('supervisor') && ! $target->hasRole('admin');
    }

    /**
     * Email petugas lapangan diatur oleh admin atau supervisor.
     */
    public function updateOwnEmail(User $actor): bool
    {
        return $actor->hasRole(['admin', 'supervisor']);
    }

    /**
     * Role admin hanya boleh diberikan oleh admin.
     */
    public function assignAdminRole(User $actor): bool
    {
        return $actor->hasRole('admin');
    }
}
