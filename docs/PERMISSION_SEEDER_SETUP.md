# Permission Seeder Setup

The central registry is `app/Support/PermissionRegistry.php`. The idempotent synchronizer adds missing permissions, built-in roles and missing built-in assignments without removing custom role assignments.

```bash
cd "/Users/kimpu/Desktop/Digital Marketing/backend"
PATH=/usr/local/opt/php/bin:$PATH php artisan auth:sync-permissions --dry-run
PATH=/usr/local/opt/php/bin:$PATH php artisan auth:sync-permissions
PATH=/usr/local/opt/php/bin:$PATH php artisan db:seed --class=RolePermissionSeeder
```

The last two commands are equivalent for permission synchronization. They do not reset the database and do not update user passwords. Cache entries owned by the authorization registry are invalidated after a write; permission checks query current role assignments.
