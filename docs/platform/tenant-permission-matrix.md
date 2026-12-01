# Tenant permission matrix

| Permission | Scope |
| --- | --- |
| `platform.dashboard.view` | Platform control center route group |
| `platform.tenants.view` | List, detail, workspace boundary |
| `platform.tenants.create` | Prospect creation |
| `platform.tenants.update` | Business profile update |
| `platform.tenants.activate` | Activate lifecycle action |
| `platform.tenants.suspend` | Suspend lifecycle action |
| `platform.tenants.restore` | Restore lifecycle action |
| `platform.tenants.archive` | Archive lifecycle action |
| `platform.tenants.members.manage` | Reserved for future membership management |
| `platform.tenants.workspaces.manage` | Reserved for future entitlement management |
| `platform.tenants.features.manage` | Reserved for future feature management |
| `platform.tenants.audit.view` | Tenant-scoped platform activity |
| `platform.tenants.export` | Reserved for a future export contract |
| `platform.billing.view` | Platform SaaS subscription billing |

The super-admin role receives registered permissions through the existing authorization synchronizer. Other roles must be explicitly granted the required permission.
