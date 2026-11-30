# Roles and permissions — Phase 03

The current backend uses users, roles, permissions, role/user and permission/role pivots, `auth:sanctum`, `administrator` and `permission:*` middleware, and model policies. Existing role seeders provide Super Admin, Content Editor, Sales Manager, and Customer roles. Customer has no administrative permissions and cannot access the admin route group.

The frontend does not treat a hidden link as authorization. New modules must add explicit permissions, policies, controller checks, and feature tests before navigation is added. Sensitive actions such as exports, settings changes, user management, publishing, and audit-log access remain protected by backend permission checks.

Future role expansion should preserve the final-super-admin safeguard and audit permission changes.
