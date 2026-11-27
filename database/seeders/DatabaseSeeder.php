<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            CatalogSeeder::class,
            DemoToursSeeder::class,
        ]);

        if (app()->environment('local')) {
            User::firstOrCreate(
                ['email' => 'admin@tours.test'],
                [
                    'name' => 'Admin Tours',
                    'password' => 'password',
                    'rol_id' => 'admin',
                    'language' => 'es',
                    'activo' => true,
                ]
            );

            $this->call(DevStaffSeeder::class);
        }
    }
}
