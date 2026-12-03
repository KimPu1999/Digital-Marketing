# Admin Resource Audit

| Area | Frontend entry points | Backend boundary | Status | Notes |
|---|---:|---|---|---|
| CMS content | 14 registered resources | `/admin/content/{resource}` | Partial | Generic create/edit/publish/archive exists; shared row action migration remains |
| Users and roles | Administration pages | `/admin/users`, `/admin/roles` | Partial | Create/edit and protected role rules exist; action icons need migration |
| CRM | CRM resource pages | `/admin/crm/*` | Partial | CRUD, archive/restore and membership actions exist; specialized workflows retained |
| Leads and inquiries | Leads page | `/admin/leads`, `/admin/quote-requests` | Partial | View, status, assignment, export and notes exist |
| Tenants | Platform tenant pages | `/admin/platform/tenants` | Partial | Search, filters, pagination, create and detail route exist; closure is protected |
| Support | Support page | `/admin/support/tickets/*` | Partial | View, assignment, reply, notes and status transitions exist |
| Finance | Finance pages | `/admin/finance/*` | Partial | Domain-specific draft and posting workflows; no generic destructive CRUD |
| Operations | System/launch pages | `/admin/system/*`, `/admin/launch/*` | Passed route mapping | Read-only metrics plus explicit flag/readiness mutations |
| Media | Media page | `/admin/media` | Partial | Upload and delete endpoint exist; dependency checks remain server-owned |

Status is intentionally conservative: a page is not marked Passed merely because an endpoint exists.
