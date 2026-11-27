<?php

namespace App\Policies;

use App\Models\Tour;
use App\Models\User;

class TourPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function view(User $user, Tour $tour): bool
    {
        return $this->isTeam($user);
    }

    public function create(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function update(User $user, Tour $tour): bool
    {
        return $this->isTeam($user);
    }

    public function delete(User $user, Tour $tour): bool
    {
        return $user->isAdmin() && $user->activo;
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin() && $user->activo;
    }

    public function publish(User $user, Tour $tour): bool
    {
        return $user->isAdmin() && $user->activo;
    }

    public function updatePrices(User $user, Tour $tour): bool
    {
        return $user->isAdmin() && $user->activo;
    }

    public function updateFeatured(User $user, Tour $tour): bool
    {
        return $user->isAdmin() && $user->activo;
    }

    private function isTeam(User $user): bool
    {
        return $user->activo && $user->hasRole('admin', 'staff');
    }
}
