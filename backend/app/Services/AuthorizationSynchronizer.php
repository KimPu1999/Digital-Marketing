<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionRegistry;
use Illuminate\Support\Facades\Cache;

final class AuthorizationSynchronizer
{
    /** @return array{permissions_created: int, roles_created: int, assignments_added: int, permission_count: int} */
    public function synchronize(bool $dryRun = false): array
    {
        $definitions = PermissionRegistry::definitions();
        $roles = PermissionRegistry::roles();
        $permissionModels = [];
        $permissionsCreated = 0;
        $rolesCreated = 0;
        $assignmentsAdded = 0;

        foreach ($definitions as $slug => $name) {
            $permission = Permission::where('slug', $slug)->first();
            if (! $permission) {
                $permissionsCreated++;
                if (! $dryRun) {
                    $permission = Permission::create(['slug' => $slug, 'name' => $name]);
                }
            }
            if ($permission) {
                $permissionModels[$slug] = $permission;
            }
        }

        foreach ($roles as $slug => $definition) {
            $role = Role::where('slug', $slug)->first();
            if (! $role) {
                $rolesCreated++;
                if (! $dryRun) {
                    $role = Role::create(['slug' => $slug, 'name' => $definition['name']]);
                }
            }
            if (! $role || $dryRun) {
                continue;
            }
            $permissionIds = collect($definition['permissions'])->map(fn (string $permission) => $permissionModels[$permission]->id)->all();
            $existing = $role->permissions()->pluck('permissions.id');
            $assignmentsAdded += collect($permissionIds)->diff($existing)->count();
            $role->permissions()->syncWithoutDetaching($permissionIds);
        }

        if (! $dryRun) {
            Cache::forget('authorization.permission_registry');
        }

        return ['permissions_created' => $permissionsCreated, 'roles_created' => $rolesCreated, 'assignments_added' => $assignmentsAdded, 'permission_count' => count($definitions)];
    }
}
