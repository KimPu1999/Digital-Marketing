# Client Project Visibility

The original implementation scoped projects by `client_id` but did not have a project-level publication flag. This made client assignment equivalent to portal publication and provided no secure agency publish/revoke workflow.

Phase change:

- Added nullable `projects.client_visible`, `client_visible_at`, and `client_visible_by` fields.
- Nullable values preserve legacy client-assigned records while the migration is adopted.
- New agency publication decisions are explicit and recorded in `project_activities`.
- Portal reads exclude draft, archived, and cancelled projects and reject projects belonging to another active client membership.

No internal project notes, budgets, expenses, or employee compensation are included in the client project response.
