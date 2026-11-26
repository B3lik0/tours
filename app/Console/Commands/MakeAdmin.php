<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'user:make-admin {email} {--force : Skip the confirmation prompt}';

    protected $description = 'Give the admin role to an existing user';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user found with that email address.');

            return self::FAILURE;
        }

        if ($user->isAdmin()) {
            $this->info("{$user->email} is already an admin.");

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Give the admin role to {$user->email}?")) {
            $this->warn('No changes were made.');

            return self::FAILURE;
        }

        $user->update(['rol_id' => 'admin']);

        $this->info("{$user->email} is now an admin.");

        return self::SUCCESS;
    }
}
