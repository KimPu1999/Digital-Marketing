# Project Lifecycle

The supported status sequence is `draft`, `planning`, `active`, `in_review`, `on_hold`, `completed`, `cancelled` and `archived`.

Projects can be created directly or from a won CRM deal. Creation records the owner, manager, initial membership and activity. Updates record status history and increment the project version. Archive uses the project archive permission and stores an archive timestamp; restore returns the project to planning.

Completion is guarded by the API. All non-cancelled tasks must be complete, required deliverables must be approved, approvals cannot remain pending, and critical/high issues must be resolved. A user with `projects.complete` may provide a documented exception reason.
