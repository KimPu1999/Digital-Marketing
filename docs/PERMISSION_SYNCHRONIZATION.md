# Permission Synchronization

Run `php artisan auth:sync-permissions` after changing `PermissionRegistry`. Synchronization creates missing definitions, preserves custom role assignments, and adds registry permissions to managed roles. It does not grant security permissions to customers.
