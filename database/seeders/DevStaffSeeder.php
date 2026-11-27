<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DevStaffSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        User::firstOrCreate(
            ['email' => 'staff@tours.test'],
            [
                'name' => 'Staff Tours',
                'password' => 'password',
                'rol_id' => 'staff',
                'language' => 'es',
                'activo' => true,
            ]
        );
    }
}
