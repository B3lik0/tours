<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function view(User $user, Page $page): bool
    {
        return $this->isTeam($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Staff may only edit a draft; publishing is an admin decision (ADM-25).
     */
    public function update(User $user, Page $page): bool
    {
        if (! $this->isTeam($user)) {
            return false;
        }

        return $user->isAdmin() || $page->estado_codigo === 'borrador';
    }

    /**
     * The set of pages is fixed and legal pages can never be deleted (ADM-25).
     */
    public function delete(User $user, Page $page): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function publish(User $user, Page $page): bool
    {
        return $user->isAdmin() && $user->activo;
    }

    public function unpublish(User $user, Page $page): bool
    {
        return $this->publish($user, $page);
    }

    private function isTeam(User $user): bool
    {
        return $user->activo && $user->hasRole('admin', 'staff');
    }
}
