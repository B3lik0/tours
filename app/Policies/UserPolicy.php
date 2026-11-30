<?php

namespace App\Policies;

use App\Models\User;

/**
 * The single administrator manages the accounts; staff and customers never do.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, User $target): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, User $target): bool
    {
        return false;
    }

    public function delete(User $user, User $target): bool
    {
        return false;
    }

    public function changeRole(User $user, User $target): bool
    {
        return $this->isAdmin($user);
    }

    public function deactivate(User $user, User $target): bool
    {
        return $this->isAdmin($user);
    }

    public function reactivate(User $user, User $target): bool
    {
        return $this->isAdmin($user);
    }

    public function sendPasswordResetLink(User $user, User $target): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->activo !== false && $user->isAdmin();
    }
}
