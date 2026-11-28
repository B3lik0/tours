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

        $staff = User::firstOrCreate(
            ['email' => 'staff@tours.test'],
            [
                'name' => 'Staff Tours',
                'password' => 'password',
                'rol_id' => 'staff',
                'language' => 'es',
                'activo' => true,
            ]
        );

        if ($staff->email_verified_at === null) {
            $staff->forceFill(['email_verified_at' => now()])->save();
        }
    }
}
