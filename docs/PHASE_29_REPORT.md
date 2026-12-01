# Phase 29 — Resource Operations and Marketing Intake

## Repository audit

The existing platform already has authoritative CRM, project, task, milestone, deliverable, time-entry, timesheet, budget, expense, finance, marketing, security, and approval foundations. Phase 29 extends those records rather than creating duplicate projects, tasks, campaigns, orders, or payroll data.

## Delivered

- Added employee/contractor/team resource allocation records linked to existing projects and users.
- Added tentative versus confirmed allocation states, approval attribution, date windows, planned hours, skills, and allocation percentages.
- Added overlap protection for confirmed allocations and dashboard load summaries that identify overallocated resources.
- Added marketing request intake for design, content, website, advertising, SEO, social, analytics, and campaign-launch requests.
- Added idempotent request creation and an explicit review state before a request can be converted by an authorized workflow into an existing project/task.
- Added scoped operations permissions, backend routes, admin dashboard, migration, models, and regression tests.

## Boundaries

This phase does not fabricate employee availability, leave, skills, compensation, contractor classification, billing rates, payroll, procurement commitments, or project profitability. Capacity currently reflects recorded allocation percentages and planned hours only. Existing approved time, budget, expense, invoice, and finance records remain authoritative. No external vendor, campaign, financial, or HR mutation is performed.

## Verification

`PhaseTwentyNineOperationsTest` verifies confirmed allocation capacity protection, tentative-to-confirmed approval gating, idempotent marketing request intake, review state transitions, and separation from project tasks and finance orders.
