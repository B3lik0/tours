<?php

namespace App\Policies;

use App\Models\TourWarning;
use App\Models\User;

class TourWarningPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function view(User $user, TourWarning $warning): bool
    {
        return $this->isTeam($user);
    }

    public function create(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function update(User $user, TourWarning $warning): bool
    {
        return $this->isTeam($user);
    }

    public function delete(User $user, TourWarning $warning): bool
    {
        return $this->isTeam($user);
    }

    private function isTeam(User $user): bool
    {
        return $user->activo && $user->hasRole('admin', 'staff');
    }
}
