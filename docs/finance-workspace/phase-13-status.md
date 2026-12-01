# Finance Workspace Phase 13 status

## Implemented and verified

- Additive fixed-asset and inventory foundation migration.
- Asset categories with policy-version records, independent approval and activation.
- Asset register creation, opaque QR token generation and controlled capitalization state.
- Straight-line depreciation preview and idempotent prepared occurrence.
- Exclusive custody assignment and return workflow.
- Inventory item and warehouse records.
- Immutable receipt/issue movement ledger with idempotency and row locking.
- FIFO and weighted-average issue valuation.
- Negative inventory rejection and currency-scoped asset/inventory dashboard.
- Dedicated finance permissions, API routes and finance navigation.

## Partially implemented

- Accounting mappings are stored as optional category references, but no asset or inventory source event posts to the Phase 11 GL.
- Dashboard values are subledger-derived and explicitly marked as not reconciled to GL.
- QR tokens are generated for internal use; printable labels and camera scanning are not implemented.

## Missing or requires configuration

- CAPEX requests, budget reservations, procurement/acquisition integration and capital work in progress.
- Component assets, maintenance, warranty, insurance, physical verification, impairment, revaluation and disposal.
- Depreciation posting, closed-period checks, GL source-event integration and reconciliation.
- Stock transfers, reservations, counts, adjustments, returns, landed costs, replenishment and private exports.
- Tenant/legal-entity/warehouse membership scoping beyond the existing admin permission boundary.

This milestone is not Phase 13 completion and must not be presented as a statutory fixed-asset or inventory accounting system.

