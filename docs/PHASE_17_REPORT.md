# Phase 17 — Automation Foundation Report

## Scope completed

This increment hardens the existing Phase 15/16 automation engine rather than introducing a competing workflow system.

- Tenant-scoped automation listing, detail, update, duplicate, validation, publication, execution, run history, and cancellation.
- Tenant resolution through active `client_memberships` and the existing `clients.user_id` account link.
- Platform-wide access remains limited to users with `marketing.view_all`.
- Active workflow edits become draft revisions.
- Published workflow versions are retained and marked immutable by lifecycle convention.
- Queued jobs cancel safely when their workflow is no longer active.
- Added a tenant-aware automation dashboard endpoint backed by persisted workflow and execution records.
- Added verified workflow, execution, backlog, failure, and duration metrics to the automation workspace.
- Regression tests cover cross-tenant access and active-version revision behavior.

## Verified existing foundation

The repository already contains `AutomationWorkflow`, `AutomationVersion`, `AutomationExecution`, `AutomationRunStep`, `WorkflowDefinitionService`, and `RunAutomationWorkflow`, plus the existing marketing automation API and builder.

## Verification

- Phase 17 automation tests: 3 passed, 14 assertions.
- Adjacent lead, automation, and AI-agent tests: 11 passed, 62 assertions.
- Frontend production build: passed.

## Remaining Phase 17 work

The full brief remains partially implemented. The visual editor is currently a keyboard-accessible workflow editor rather than a React Flow-style drag-and-drop canvas. Customer journeys, email sequences, durable event/outbox processing, webhook management, quotas, AI budget enforcement, dead-letter operations, and the expanded automation monitoring/reporting surface require separate implementation and verification.

No live external automation was activated.
