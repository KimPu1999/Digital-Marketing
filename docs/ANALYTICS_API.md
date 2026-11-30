# Analytics API

Admin routes are under `/api/admin/analytics` and require Sanctum authentication, administrator status, and the analytics permission family.

- `GET /dashboard` and `GET /{section}` return live KPI data, comparison periods, trends, and source availability.
- `GET /kpis` and `POST /kpis/targets` manage the registry and targets.
- `/dashboards`, `/dashboards/{id}/widgets`, `/reports`, `/report-runs`, `/sources`, and `/data-quality` provide persistence and operational views.
- `POST /reports/{id}/preview` and `POST /reports/{id}/generate` execute validated report definitions.
- `GET /reports/{id}/export?format=csv` exports the authorized metric summary.

Use `from`, `to`, `currency`, and `client_id` filters where applicable. Currency totals are never combined without an explicit conversion rule.
