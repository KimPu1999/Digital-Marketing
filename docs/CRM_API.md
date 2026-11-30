# CRM API

All routes require Sanctum authentication, administrator access, and the relevant CRM permission.

- `GET /api/admin/crm/dashboard`
- `GET /api/admin/crm/pipelines`
- `GET /api/admin/crm/lead-sources`
- `GET /api/admin/crm/inquiries`, `GET /api/admin/crm/calendar`
- `GET /api/admin/crm/lead-scoring`, `PATCH /api/admin/crm/lead-scoring/{id}`
- `GET|POST /api/admin/crm/quotations`, `GET|PATCH /api/admin/crm/quotations/{id}`
- `GET|POST /api/admin/crm/{clients|companies|contacts|leads|deals|follow-ups|activities|communications|notes|consultations|tags}`
- `PATCH /api/admin/crm/{resource}/{id}`
- `POST /api/admin/crm/leads/{id}/convert`
- `POST /api/admin/crm/leads/{id}/score`
- `GET /api/admin/crm/export/{clients|companies|contacts|leads|deals|follow-ups}`
- `POST /api/admin/crm/import/{clients|companies|contacts|leads|deals}` and `/preview`
- `POST /api/admin/crm/attachments` and `GET /api/admin/crm/attachments/{id}`
- `GET /api/admin/crm/timeline/{clients|companies|contacts|leads|deals}/{id}`
- `GET /api/admin/crm/reports`, `GET /api/admin/crm/settings`, `GET /api/admin/crm/segments`

List endpoints support `search`, `status`, and bounded `per_page`. Dashboard supports optional `from`, `to`, `assigned_to`, `source`, `pipeline_id`, and `currency` filters; calendar supports `from` and `to`. Quotation drafts store line-item price snapshots and are never treated as revenue. Responses use the existing `{ data: ... }` convention. Validation and authorization occur in Laravel middleware/controller boundaries.
