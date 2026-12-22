<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class GrantSuperAdminRole extends Command
{
    protected $signature = 'cineverse:grant-super-admin {email : Email address of the existing user}';

    protected $description = 'Grant the Super Admin role to an existing user after confirmation';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error('No active user was found with that email address.');

            return self::FAILURE;
        }

        if (! $this->confirm("Grant the Super Admin role to {$email}?", false)) {
            $this->info('No role changes were made.');

            return self::FAILURE;
        }

        $role = Role::query()->firstOrCreate(
            ['slug' => 'super-admin'],
            ['name' => 'Super Admin'],
        );

        $user->roles()->syncWithoutDetaching([$role->id]);

        $this->components->info("Super Admin access granted to {$email}.");

        return self::SUCCESS;
    }
}
