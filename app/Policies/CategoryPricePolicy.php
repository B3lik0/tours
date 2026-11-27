<?php

namespace App\Policies;

use App\Models\CategoryPrice;
use App\Models\User;

class CategoryPricePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, CategoryPrice $price): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, CategoryPrice $price): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return $user->activo && $user->isAdmin();
    }
}
