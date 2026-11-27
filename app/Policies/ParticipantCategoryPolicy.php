<?php

namespace App\Policies;

use App\Models\ParticipantCategory;
use App\Models\User;

class ParticipantCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function view(User $user, ParticipantCategory $category): bool
    {
        return $this->isTeam($user);
    }

    public function create(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function update(User $user, ParticipantCategory $category): bool
    {
        return $this->isTeam($user);
    }

    public function delete(User $user, ParticipantCategory $category): bool
    {
        return $this->isTeam($user);
    }

    private function isTeam(User $user): bool
    {
        return $user->activo && $user->hasRole('admin', 'staff');
    }
}
