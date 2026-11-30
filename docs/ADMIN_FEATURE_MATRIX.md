# Admin feature matrix

| Module | Current state | API/data support | Priority |
| --- | --- | --- | --- |
| Dashboard | Implemented with database-backed counts | `/api/admin/dashboard` | High |
| Leads / CRM intake | Implemented with filters, assignment, notes, status, archive, export | `/api/admin/leads` | High |
| Services, packages, portfolio, blog, FAQs | Implemented through shared content manager | `/api/admin/content/*` | High |
| Testimonials, categories, case studies | Shared content routes exist | `/api/admin/content/*` | Medium |
| Media library | Implemented with validation and safe deletion | `/api/admin/media` | High |
| Settings/navigation | Implemented for configured groups | `/api/admin/settings`, `/api/admin/navigation` | High |
| Staff/users/roles | Administrator users and seeded roles exist | `/api/admin/users`, `/api/admin/roles` | High |
| Audit logs | Implemented | `/api/admin/audit-logs` | High |
| Clients | Not implemented | No model, migration, route, or screen found | Critical for portal |
| Campaigns | Not implemented | No model, migration, route, or screen found | High |
| Tasks | Not implemented | No model, migration, route, or screen found | High |
| Analytics/reports | Dashboard summaries only; no reporting module | No report model/export beyond lead CSV | Medium |
| Appointments | Not implemented | No model, migration, route, or screen found | Medium |
| Quotations/contracts | Quote intake exists; commercial quotation and contract workflows absent | Quote request only | High |
| Invoices/payments/subscriptions/expenses | Not implemented | No financial models or payment integration | High |
| Notifications | Backend lead notifications exist; admin notification center absent | Queued notification class only | Medium |
| System monitoring | No application monitoring screen | Health endpoint and deployment guidance only | Medium |
| Client portal | Not implemented | No client-scoped auth or resources | High |

The UI must not expose links for modules until their backend contracts and meaningful workflows exist.
