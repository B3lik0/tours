<?php

namespace App\Policies;

use App\Models\Departure;
use App\Models\User;

class DeparturePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function view(User $user, Departure $departure): bool
    {
        return $this->isTeam($user);
    }

    public function create(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function update(User $user, Departure $departure): bool
    {
        return $this->isTeam($user);
    }

    public function delete(User $user, Departure $departure): bool
    {
        return $user->activo && $user->isAdmin();
    }

    public function updatePrices(User $user, Departure $departure): bool
    {
        return $user->activo && $user->isAdmin();
    }

    private function isTeam(User $user): bool
    {
        return $user->activo && $user->hasRole('admin', 'staff');
    }
}
