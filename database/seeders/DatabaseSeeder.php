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
            PageSeeder::class,
        ]);

        if (app()->environment('local')) {
            $admin = User::firstOrCreate(
                ['email' => 'admin@tours.test'],
                [
                    'name' => 'Admin Tours',
                    'password' => 'password',
                    'rol_id' => 'admin',
                    'language' => 'es',
                    'activo' => true,
                ]
            );

            // The site's account area requires a verified email; a dev admin
            // must be able to sign in without going through the mail flow.
            if ($admin->email_verified_at === null) {
                $admin->forceFill(['email_verified_at' => now()])->save();
            }

            $this->call(DevStaffSeeder::class);
        }
    }
}
