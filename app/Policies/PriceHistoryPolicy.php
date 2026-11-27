<?php

namespace App\Policies;

use App\Models\PriceHistory;
use App\Models\User;

class PriceHistoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activo && $user->isAdmin();
    }

    public function view(User $user, PriceHistory $history): bool
    {
        return $user->activo && $user->isAdmin();
    }
}
