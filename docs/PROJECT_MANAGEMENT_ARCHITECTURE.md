# Project Management Architecture

The project management feature is split into three layers:

1. **Laravel domain layer** — project, task, time, budget, document, deliverable, approval, risk and issue models backed by one foundation migration.
2. **Admin API layer** — `AdminProjectController` exposes scoped JSON endpoints under `/api/admin`, protected by Sanctum, administrator middleware and granular project permissions.
3. **Next admin layer** — the project dashboard, list views and detail tabs use the shared `admin-api` client, so CSRF refresh, session errors and unavailable-server messages behave like the existing admin modules.

The API owns lifecycle validation and access scope. The frontend presents the workflow and sends validated mutations; it does not duplicate authorization decisions.

## Main aggregates

- `Project` is the aggregate root for delivery work.
- `ProjectTask`, `ProjectMilestone`, `ProjectMember` and `ProjectActivity` describe delivery execution.
- `TimeEntry`, `ActiveTimer` and `Timesheet` describe time capture and review.
- `ProjectBudget`, `ProjectExpense` and budget revisions describe financial control.
- Documents, deliverables, approvals, risks and issues remain project-scoped records.

All project lookups pass through the controller's scoped project query unless an operation explicitly loads an approval, task or document and then re-checks its project.
