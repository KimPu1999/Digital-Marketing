# Project Database Schema

The migration `2026_11_30_094002_create_project_management_foundation.php` creates the Phase 06 tables. Foreign keys use the existing users, clients, companies, deals, project tasks and project categories where applicable.

## Core tables

| Table | Purpose |
| --- | --- |
| `projects` | Project identity, CRM links, lifecycle, dates, budget, objectives and scope |
| `project_categories` | Active project category catalog |
| `project_templates`, `project_template_tasks` | Reusable project blueprints |
| `project_status_histories` | Lifecycle transition audit |
| `project_members` | User membership, role and responsibility |
| `project_milestones` | Dates, owners and milestone status |
| `project_tasks` | Hierarchical delivery tasks and progress |
| `task_assignees`, `task_dependencies` | Task assignments and dependency graph |
| `task_status_histories` | Task transition audit |

## Control tables

`project_time_entries`, `project_active_timers`, `project_timesheets`, `project_budgets`, `project_budget_revisions` and `project_expenses` provide time and cost control. `project_documents`, `project_deliverables`, `project_deliverable_versions` and `project_approvals` provide evidence and review history.

## Governance tables

`project_change_requests`, `project_risks`, `project_issues`, `project_activities`, `project_settings` and `project_recurring_tasks` provide extension points for later workflow modules. JSON columns are used for flexible objectives, scope, service IDs, labels, tags and activity properties.
