<?php

namespace App\Policies;

use App\Models\DeparturePrice;
use App\Models\User;

class DeparturePricePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, DeparturePrice $price): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, DeparturePrice $price): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, DeparturePrice $price): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->activo && $user->isAdmin();
    }
}
