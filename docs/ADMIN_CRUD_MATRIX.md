# Admin CRUD Matrix

| Resource family | View | Create | Edit | Delete | Archive/restore | Search/filter/page | Permission boundary |
|---|---|---|---|---|---|---|---|
| CMS content | Passed | Passed | Passed | Archive | Partial | Passed | content permissions |
| CRM clients/companies/contacts | Passed | Passed | Passed | Archive | Passed | Passed | `crm.read/manage` |
| Leads/quote requests | Passed | API-dependent | Status/edit | Protected archive | Partial | Passed | lead permissions |
| Users | Partial | Passed | Passed | Protected | Protected | Partial | `users.manage` |
| Roles | Partial | Passed | Passed | Protected dependency check | N/A | Partial | `roles.manage` |
| Tenants | Passed | Passed | Partial | Closure workflow only | Partial | Passed | platform tenant policy |
| Support tickets | Passed | Client/API | Passed | Not applicable | Status workflow | Passed | support permissions |
| Finance/accounting | Passed | Domain-specific | Draft-only | Draft-only | Reversal workflow | Partial | finance permissions |
| Payments/receipts | Passed | Domain-specific | Adjustment workflow | Not applicable | Not applicable | Partial | audited financial policy |
| System metrics/audit logs | Passed | N/A | N/A | N/A | N/A | Partial | read-only policy |

`Partial` means the behavior exists in specialized code but has not yet been migrated to every shared visual action primitive.
