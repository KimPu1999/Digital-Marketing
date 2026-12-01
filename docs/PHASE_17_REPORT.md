# Phase 17 implementation report

## Audit summary

The existing platform is a Laravel 13 API with Sanctum, a permission registry and queue-ready jobs, paired with a Next.js 16 React frontend. Phase 16 already supplied the AI provider abstraction, AI usage records, marketing campaigns, email consent/suppression, CRM lead scoring, client portal scoping, and a basic idempotent automation record. The automation UI and execution model were the primary incomplete areas.

## Completed in this increment

- Added backward-compatible workflow definition validation for bounded node graphs.
- Added workflow versions so executions pin the definition version used at start time.
- Added workflow lifecycle controls: draft, active, paused, and archived.
- Added workflow duplication, validation, publishing, pausing, archiving, run history, cancellation, and idempotent execution endpoints.
- Added queued workflow processing with retry/backoff metadata and per-node run-step records.
- Added schedule and reusable-template persistence foundations.
- Added a functional keyboard-accessible workflow builder to the Marketing > Automation workspace.
- Preserved the Phase 16 legacy `trigger` + `steps` create payload and execution behavior.
- Added the requested automation/AI/email/content/integration permission names to the permission registry without changing administrator separation.

## Files added or changed

- `backend/database/migrations/2026_12_01_170000_extend_automation_engine.php`
- `backend/app/Models/AutomationVersion.php`
- `backend/app/Models/AutomationRunStep.php`
- `backend/app/Models/AutomationWorkflow.php`
- `backend/app/Models/AutomationExecution.php`
- `backend/app/Services/Automation/WorkflowDefinitionService.php`
- `backend/app/Jobs/RunAutomationWorkflow.php`
- `backend/app/Http/Controllers/Api/AdminMarketingController.php`
- `backend/routes/api.php`
- `backend/app/Support/PermissionRegistry.php`
- `frontend/src/components/automation-builder.tsx`
- `frontend/src/components/marketing-workspace.tsx`

## Database changes

The migration is additive and backward-compatible. It adds workflow lifecycle timestamps, execution `workflow_version`, `automation_versions`, `automation_run_steps`, `automation_schedules`, and `automation_templates`. No reset, truncate, or destructive data migration was used.

## Automation API

Under `/api/admin/marketing`:

- `GET/POST /automations`
- `GET/PUT /automations/{id}`
- `POST /automations/{id}/duplicate`
- `POST /automations/{id}/validate`
- `POST /automations/{id}/publish`
- `POST /automations/{id}/pause`
- `POST /automations/{id}/archive`
- `POST /automations/{id}/execute`
- `GET /automations/{id}/runs`
- `POST /automation-runs/{runId}/cancel`

## Verification

- `php artisan test`: 74 tests passed, 328 assertions.
- `npm run build`: passed with Next.js production compilation and TypeScript checks.
- PHP syntax checks passed for all new and modified backend files.
- Migration dry-run passed against the existing SQLite test database.

## Remaining limitations

This increment establishes the production-safe automation core and UI. Provider-specific outbound actions, full event listener coverage, cron schedule dispatch, email sequence tables, content-calendar CRUD, and tenant billing/quota enforcement still require integration with the platform's configured providers and existing subscription model. The queue job currently records validated internal steps and waits; it intentionally does not fabricate external email, social, webhook, or AI provider success when those integrations are unavailable.

Required worker command remains the existing Laravel worker command, for example `php artisan queue:work --tries=3`; scheduled automation dispatch should be added to the existing scheduler once a deployment's scheduler/queue backend is enabled.
