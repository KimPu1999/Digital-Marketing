<?php

namespace App\Console\Commands;

use App\Services\AuthorizationSynchronizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('auth:sync-permissions {--dry-run : Report missing records without writing them}')]
#[Description('Synchronize the permission registry and built-in roles without removing existing assignments.')]
class SyncAuthorizationPermissions extends Command
{
    public function handle(AuthorizationSynchronizer $synchronizer): int
    {
        $result = $synchronizer->synchronize((bool) $this->option('dry-run'));
        $this->info(($this->option('dry-run') ? 'Dry run: ' : '').'permission registry contains '.$result['permission_count'].' permissions.');
        $this->line('Permissions created: '.$result['permissions_created']);
        $this->line('Roles created: '.$result['roles_created']);
        $this->line('Role assignments added: '.$result['assignments_added']);

        return self::SUCCESS;
    }
}
