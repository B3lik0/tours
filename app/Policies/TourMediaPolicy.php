<?php

namespace App\Policies;

use App\Models\TourMedia;
use App\Models\User;

class TourMediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function view(User $user, TourMedia $media): bool
    {
        return $this->isTeam($user);
    }

    public function create(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function update(User $user, TourMedia $media): bool
    {
        return $this->isTeam($user);
    }

    public function delete(User $user, TourMedia $media): bool
    {
        return $this->isTeam($user);
    }

    private function isTeam(User $user): bool
    {
        return $user->activo && $user->hasRole('admin', 'staff');
    }
}
