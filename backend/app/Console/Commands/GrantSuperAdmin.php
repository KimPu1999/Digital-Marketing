<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('auth:grant-super-admin {email : Exact existing account email} {--yes : Skip the confirmation prompt}')]
#[Description('Assign the Super Administrator role to one explicitly selected existing account.')]
class GrantSuperAdmin extends Command
{
    public function handle(): int
    {
        $user = User::whereRaw('lower(email) = ?', [strtolower(trim((string) $this->argument('email')))])->first();
        if (! $user) {
            $this->error('No account matched that exact email. No account was changed.');

            return self::FAILURE;
        }
        $role = Role::where('slug', 'super-admin')->first();
        if (! $role) {
            $this->error('The super-admin role does not exist. Run auth:sync-permissions first.');

            return self::FAILURE;
        }
        if (! $this->option('yes') && ! $this->confirm('Grant Super Administrator to '.$user->email.'?')) {
            return self::SUCCESS;
        }
        $user->roles()->syncWithoutDetaching([$role->id]);
        $this->info('Super Administrator role assigned to '.$user->email.'.');

        return self::SUCCESS;
    }
}
