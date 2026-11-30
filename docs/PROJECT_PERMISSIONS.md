# Project Permissions

The Phase 06 seeder adds granular permissions including `projects.read`, `projects.view_all`, `projects.manage`, `projects.archive`, `projects.team`, `projects.tasks`, `projects.tasks.assign`, `projects.milestones`, `projects.time`, `projects.time.view_all`, `projects.timesheets.approve`, `projects.budget`, `projects.expenses`, `projects.expenses.approve`, `projects.documents`, `projects.deliverables`, `projects.deliverables.review`, `projects.approvals`, `projects.approvals.manage`, `projects.risks`, `projects.issues`, `projects.complete` and `projects.export`.

Sales managers receive the full project set. Sales representatives receive read, task, time, expense, document, deliverable, risk and issue capabilities while remaining scoped to projects they manage, own or join. Super administrators receive all seeded permissions.

The API checks both route middleware and controller-level permissions for sensitive mutations. Project existence is hidden from users outside their scope.
