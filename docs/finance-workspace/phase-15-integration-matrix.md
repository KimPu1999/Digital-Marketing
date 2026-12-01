# Finance Workspace Phase 15 Integration Matrix

Status values use the Phase 15 vocabulary: Implemented and Verified, Implemented but Not Verified, Partially Implemented, Missing, Requires Configuration, Requires Authorization, Broken, or Blocked.

| Area | Existing source/API | Current status | Evidence or boundary |
|---|---|---|---|
| Finance dashboard | `GET /api/admin/finance/dashboard` | Implemented and Verified | Existing source-backed dashboard and Phase 01/07 coverage |
| Billing | invoices, quotations, orders, contracts | Partially Implemented | Operational billing exists; full accounting recognition is not connected |
| Payments | confirmed payments, proofs, allocations | Partially Implemented | Verification and allocation flows exist; live providers remain disabled |
| Expenses | expenses and approval lifecycle | Implemented and Verified | Phase 05 feature coverage; accounting effect is not universal |
| Procurement/AP | suppliers and procurement records | Partially Implemented | Supplier foundation exists; authoritative payable control total is unavailable |
| AR | invoice balances and aging | Implemented and Verified | Phase 07 effective-balance tests |
| Banking | bank-account registry | Partially Implemented | Registry masks identifiers; current reconciled balances are unavailable |
| Revenue recognition | revenue overview | Partially Implemented | Billed/collection metrics exist; recognized revenue is explicitly unavailable |
| FP&A | budgets, commitments, forecast | Implemented and Verified | Phase 10 keeps forecasts separate from actual journals |
| Accounting | books, accounts, journals, statements | Partially Implemented | Phase 11 manual posting and balance checks; complete statement gate is open |
| Tax | versioned tax policies and transactions | Implemented and Verified | Phase 12 targeted coverage; statutory filing is not inferred |
| Payroll | payroll liabilities | Missing | No authoritative payroll source in this read model |
| Assets/inventory | register, depreciation preparation, valuation | Partially Implemented | Phase 13 tests; depreciation posting and full GL integration remain open |
| Group finance | entities, ownership, groups, intercompany, FX | Partially Implemented | Phase 14 foundation; no approved consolidation snapshot |
| Control Center | `/api/admin/finance/control-center` | Implemented and Verified | Phase 15 test file; read-only by design |
| Finance UI | Next.js admin routes | Partially Implemented | Lint/type checks pass; browser E2E and all responsive states remain open |
| Production readiness | deployment, backup, monitoring | Blocked | No restoration and staging evidence was claimed |
