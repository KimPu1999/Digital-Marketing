# Phase 06 — Enterprise Project Management Report

Phase 06 adds a Laravel project delivery domain and a Next.js admin workspace for managing projects created from won CRM opportunities.

## Delivered

- Project lifecycle: draft, planning, active, in review, on hold, completed, cancelled and archived.
- Project categories, reusable templates and template task cloning.
- Project managers, owners, members, milestones and project activity timeline.
- Task CRUD, status history, assignees, dependencies and cycle prevention.
- Completion guards for unfinished tasks, required deliverables, pending approvals and critical/high issues.
- Manual time entries, one active timer per user, timesheets and approval status.
- Budget revisions, approved expenses and budget exposure summaries.
- Private project documents and deliverable versions.
- Deliverable review, polymorphic approval records, risks and issues.
- Dashboard counts, project/task reports and permission-based data scope.
- Admin navigation, project dashboard, project list, templates, reports and project detail tabs.

## Important workflow rules

Projects may be created from won opportunities only. The opportunity's client and company are copied when those values are not supplied. A deal can produce only one project. A representative sees projects where they are the manager, owner or active member; users with project-wide permissions can see all projects.

## Deliberate follow-up scope

The data model contains extension points for change requests, recurring tasks, checklists and settings, but their full UI and scheduling workflow are not part of this phase. Gantt editing, calendar integration, comments/discussions, notifications, client portal pages, PDF/CSV report export and a complete service catalog filter remain follow-up work. The current reporting endpoint is JSON only.

## Verification

- `PhaseSixProjectManagementTest`: 6 tests, 28 assertions passed.
- Frontend ESLint passed.
- Frontend TypeScript check passed after the production build generated `.next/types`.
- Frontend production build passed with the Phase 06 routes.
- Laravel Pint formatted the changed PHP files.
