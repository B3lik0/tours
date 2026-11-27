<?php

namespace Tests\Feature\Admin\Concerns;

use App\Models\Tour;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

trait AdminTestHelpers
{
    protected function admin(): User
    {
        return User::factory()->create([
            'rol_id' => 'admin',
            'activo' => true,
            'password' => Hash::make('password'),
        ]);
    }

    protected function staff(): User
    {
        return User::factory()->create([
            'rol_id' => 'staff',
            'activo' => true,
            'password' => Hash::make('password'),
        ]);
    }

    protected function customer(): User
    {
        return User::factory()->create([
            'rol_id' => 'customer',
            'activo' => true,
            'password' => Hash::make('password'),
        ]);
    }

    protected function inactiveAdmin(): User
    {
        return User::factory()->create([
            'rol_id' => 'admin',
            'activo' => false,
            'password' => Hash::make('password'),
        ]);
    }

    protected function tour(string $slug = 'chichen-itza-clasico'): Tour
    {
        return Tour::query()->where('slug', $slug)->firstOrFail();
    }
}
