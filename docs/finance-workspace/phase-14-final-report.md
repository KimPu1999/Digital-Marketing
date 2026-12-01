# Finance Workspace Phase 14 Final Report

Phase 14 establishes the controlled multi-entity source-of-truth layer without creating a second general ledger or pretending that consolidation is complete.

## Delivered

The backend now provides authorized endpoints for entity management, entity memberships, ownership review, reporting groups, group accounts, account mappings, intercompany agreements, intercompany transaction drafts/approvals, exchange-rate approval, and currency-conversion previews. The frontend exposes the corresponding group-finance navigation and configuration-aware pages.

All new monetary conversion paths use decimal-safe `FinanceMoney` arithmetic. Intercompany records use unique identifiers and idempotency keys. Approval endpoints reject the preparer, and non-super-admin reads are restricted to active entity memberships.

## Integrity boundaries

Existing accounting books and posted journals remain authoritative. A group record does not post an entity journal. A reporting group does not imply control, and an entity does not imply a subsidiary relationship. Exchange-rate conversion rejects missing or unapproved rates. Treasury and consolidated statement values remain unavailable until their evidence-backed source layers are implemented.

## Next implementation order

1. Add reporting-package versions and validation evidence.
2. Add approved translation policies/runs and immutable consolidation inputs.
3. Add deterministic group trial balance, elimination preparation, and review workflow.
4. Integrate intercompany billing/settlement with existing invoice, supplier, AR/AP, and accounting source events.
5. Add treasury snapshots and liquidity forecasts as read-only planning records.
6. Add exports, queues, audit events, tenant-wide scope enforcement, and end-to-end consolidation scenarios.
