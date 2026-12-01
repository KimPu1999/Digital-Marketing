# Finance Workspace Phase 14 Audit

## Scope

Phase 14 requests a complete multi-entity group-finance suite: legal entities, ownership, group reporting, intercompany accounting, multi-currency, consolidation, treasury, forecasts, exports, and closing controls.

## Repository baseline

- Laravel/PHP backend with Sanctum authentication, permission middleware, existing Finance Workspace services, and Phase 11 double-entry accounting.
- Next.js/React/TypeScript/Tailwind frontend with a shared admin shell and finance workspace component.
- Existing authoritative ledger tables are `finance_accounting_books`, `finance_accounting_accounts`, `finance_accounting_journals`, and posted journal lines.
- Existing currency registry and exchange-rate table are reused; the Phase 14 migration adds approval/version metadata without replacing them.
- Phase 12 tax and Phase 13 fixed-asset/inventory services are present and remain separate from the new group layer.

## Findings

1. No legal-entity model, membership scope, ownership registry, reporting group, group chart, or intercompany registry existed.
2. Accounting books used a nullable text `legal_entity`; no authoritative foreign-key link existed. Phase 14 adds a nullable `entity_id` so legacy books are preserved and can be mapped deliberately.
3. Existing rates were directly editable and had no approval/version state. The new registry keeps the existing table and adds rate type, provider reference, approval status, approver, timestamp, and version.
4. No consolidation run, reporting-package, elimination-journal, or published consolidated statement layer exists. Consolidated monetary KPIs therefore remain explicitly unavailable.
5. No general tenant identifier or legal-entity membership middleware exists elsewhere in the repository. Phase 14 scopes the new records through entity memberships for non-super-admin users, while a broader tenant migration remains a prerequisite for cross-tenant group reporting.
6. Existing bank and ledger data cannot prove freely transferable group cash. Treasury pages therefore expose a boundary state and do not execute transfers.

## Baseline and verification commands

The repository baseline already contained the Phase 1–13 implementation and tests. Phase 14 verification used:

```text
php artisan migrate --force                         exit 0
php artisan test --filter=FinanceWorkspacePhaseFourteenTest  exit 0
npm run lint && npx tsc --noEmit && npm run build   exit 0
```

The full backend suite is run after this milestone and recorded in `phase-14-status.md`.
