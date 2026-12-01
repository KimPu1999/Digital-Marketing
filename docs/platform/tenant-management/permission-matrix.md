# Permission matrix

| Area | Platform operator | Tenant administrator | Tenant member | Current state |
| --- | --- | --- | --- | --- |
| Tenant lifecycle | platform permission | no | no | Existing platform routes |
| Business profile | platform update permission | no | no | Existing platform route |
| Membership lifecycle | planned | planned | no | Read-only KPI only |
| Organization structure | planned | planned | no | Not configured |
| Tenant roles | planned | planned with delegation limits | no | Global roles only |
| Workspace entitlement | planned | planned | read if granted | No entitlement registry |
| Internal finance | platform boundary | tenant finance boundary | policy-dependent | Not exposed by tenant detail |
| Audit activity | platform audit permission | planned scoped read | no | Platform tenant activity exists |

This is a design matrix, not an authorization grant. The current routes continue to enforce platform administrator middleware and platform permissions.
