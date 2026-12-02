<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin {email? : Administrator email address} {--name= : Administrator name}';
    protected $description = 'Create the first or an additional administrator securely';

    public function handle(): int
    {
        $email = Str::lower(trim((string) ($this->argument('email') ?: $this->ask('Administrator email'))));
        $name = trim((string) ($this->option('name') ?: $this->ask('Administrator name', 'Northstar Administrator')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
            $this->error('A valid email and non-empty name are required.');
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('An account with this email already exists. No credentials were changed.');
            return self::FAILURE;
        }
        $password = $this->secret('Password (8 to 12 characters)');
        $confirmation = $this->secret('Confirm password');
        if (! is_string($password) || strlen($password) < 8 || strlen($password) > 12 || $password !== $confirmation) {
            $this->error('Passwords must match and contain 8 to 12 characters.');
            return self::FAILURE;
        }
        $role = Role::where('slug', 'super-admin')->first();
        if (! $role) {
            $this->error('The super-admin role is missing. Run the role seeder first.');
            return self::FAILURE;
        }
        $user = User::create(['name' => $name, 'email' => $email, 'password' => $password, 'status' => 'active', 'email_verified_at' => now()]);
        $user->roles()->sync([$role->id]);
        $this->info("Administrator {$email} created.");
        return self::SUCCESS;
    }
}
