<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PermissionRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('auth:inspect-admin {email : Exact account email to inspect}')]
#[Description('Inspect an account status, roles and effective permissions without exposing credentials.')]
class InspectAdminAccount extends Command
{
    public function handle(): int
    {
        $user = User::with('roles.permissions')->whereRaw('lower(email) = ?', [strtolower(trim((string) $this->argument('email')))])->first();
        if (! $user) {
            $this->error('No account matched that exact email.');

            return self::FAILURE;
        }
        $permissions = $user->roles->flatMap->permissions->pluck('slug')->unique()->sort()->values();
        $missing = collect(array_keys(PermissionRegistry::definitions()))->diff($permissions)->values();
        $this->table(['Field', 'Value'], [
            ['ID', (string) $user->id], ['Email', $user->email], ['Status', $user->status],
            ['Email verified', $user->hasVerifiedEmail() ? 'yes' : 'no'], ['Administrator', $user->isAdministrator() ? 'yes' : 'no'],
            ['Roles', $user->roles->pluck('slug')->join(', ') ?: 'none'], ['Effective permissions', (string) $permissions->count()],
        ]);
        $this->line('Permissions: '.$permissions->join(', '));
        if ($missing->isNotEmpty()) {
            $this->warn('Missing registry permissions: '.$missing->join(', '));
        }

        return self::SUCCESS;
    }
}
