# Project API

All endpoints are under `/api/admin`, require a Sanctum administrator session and use the permissions listed in [PROJECT_PERMISSIONS.md](PROJECT_PERMISSIONS.md).

## Project resources

- `GET /projects/dashboard`
- `GET /projects`
- `POST /projects`
- `GET|PATCH|DELETE /projects/{id}`
- `POST /projects/{id}/restore`
- `GET /projects/categories`
- `GET|POST /projects/templates`
- `GET|POST /projects/{id}/tasks`
- `GET|POST /projects/{id}/milestones`
- `GET|POST /projects/{id}/members`
- `GET|PUT /projects/{id}/budget`
- `GET|POST /projects/{id}/expenses`
- `GET|POST /projects/{id}/documents`
- `GET|POST /projects/{id}/deliverables`
- `GET|POST /projects/{id}/approvals`
- `GET|POST /projects/{id}/risks`
- `GET|POST /projects/{id}/issues`
- `GET /projects/{id}/timeline`

## Cross-project actions

Task updates, assignments and dependencies; milestone, member, deliverable and issue updates; document downloads; timer start/stop; time entries; timesheet submit/approve; expense approval; and `GET /project-reports` are exposed as additional admin routes in `backend/routes/api.php`.

List responses follow Laravel pagination. Mutations return a `data` object. Validation uses HTTP 422, access scope uses 404 to avoid leaking project existence, permission failures use 403, duplicate opportunity conversion uses 409, and expired sessions use the existing 401/419 handling.
