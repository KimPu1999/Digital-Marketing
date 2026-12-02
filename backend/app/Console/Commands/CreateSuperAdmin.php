<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

#[Signature('auth:create-super-admin {email : New account email} {--name= : Display name; prompted when omitted}')]
#[Description('Create one Super Administrator interactively without accepting a hardcoded password.')]
class CreateSuperAdmin extends Command
{
    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A valid email address is required.');

            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('That account already exists. Use auth:grant-super-admin for an existing account.');

            return self::FAILURE;
        }
        $name = trim((string) ($this->option('name') ?: $this->ask('Display name')));
        $password = (string) $this->secret('Password (8 to 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');
        if (strlen($password) < 8 || strlen($password) > 12 || $password !== $confirmation) {
            $this->error('The password must be 8 to 12 characters and both entries must match.');

            return self::FAILURE;
        }
        $role = Role::where('slug', 'super-admin')->first();
        if (! $role) {
            $this->error('The super-admin role does not exist. Run auth:sync-permissions first.');

            return self::FAILURE;
        }
        $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password), 'status' => 'active']);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->roles()->attach($role->id);
        $this->info('Super Administrator created for '.$user->email.'.');

        return self::SUCCESS;
    }
}
