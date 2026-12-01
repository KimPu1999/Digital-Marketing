# Roles and permissions

The current `roles`, `permissions`, and `role_user` registry is platform/global. It is not safe to treat it as a tenant-scoped role system. The tenant detail page labels this boundary `platform_only`.

The target design needs tenant role definitions, permission assignments, scope constraints, protected permissions, delegation rules, and an authorization service that evaluates actor, tenant, workspace, resource, action, and policy context.
