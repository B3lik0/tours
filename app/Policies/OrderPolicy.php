<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isTeam($user);
    }

    public function view(User $user, Order $order): bool
    {
        return $this->isTeam($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Order $order): bool
    {
        return false;
    }

    public function delete(User $user, Order $order): bool
    {
        return false;
    }

    public function refund(User $user, Order $order): bool
    {
        return $this->isAdmin($user);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->isAdmin($user);
    }

    public function reschedule(User $user, Order $order): bool
    {
        return $this->isTeam($user);
    }

    public function export(User $user): bool
    {
        return $this->isAdmin($user);
    }

    private function isTeam(User $user): bool
    {
        return $user->activo && $user->hasRole('admin', 'staff');
    }

    private function isAdmin(User $user): bool
    {
        return $user->activo && $user->isAdmin();
    }
}
