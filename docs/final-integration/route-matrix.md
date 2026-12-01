# Route matrix

The Laravel route registry reports 595 registered routes, including 513 `/api/admin` routes. The Next.js app contains 71 `page.tsx` route files. Admin navigation is permission-aware through `frontend/src/components/admin-shell.tsx`; API authorization is enforced by Sanctum, `EnsureAdministrator`, permission middleware, and domain checks.

| Workspace | Frontend evidence | Backend evidence | Verification |
|---|---|---|---|
| Public website | `frontend/src/app/**` public pages | Public content/settings routes | Backend and content tests |
| Admin core | `/admin`, `/admin/login`, `/admin/system/**` | Auth, system, operations routes | Auth, operations, QA tests |
| Platform | `/admin/platform`, `/admin/administration` | Platform and administration controllers | Dashboard Phase 02/10 tests |
| CRM | `/admin/crm/**` | CRM and lead controllers | CRM/lead tests |
| Delivery | `/admin/projects/**`, `/admin/employee` | Project/employee controllers | Project/employee tests |
| Marketing | `/admin/marketing/**` | Marketing, advertising, SEO, social controllers | Phase 07/24–26 tests |
| Finance | `/admin/finance/**` | Finance controllers | Finance tests |
| AI | `/admin/ai/**` | AI controllers and agent engine | AI tests |
| BI | `/admin/analytics/**`, `/admin/analytics/studio` | BI controller/service | BI and Dashboard Phase 09 tests |
| Client portal | `/portal/[section]` | Client portal controller | Portal isolation tests |

Dynamic direct navigation and browser-level E2E were not run in this headless audit; they remain a verification follow-up.
