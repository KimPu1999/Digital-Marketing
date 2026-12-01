# Finance Workspace Phase 01 Status

| Feature | Classification | Evidence |
|---|---|---|
| Existing finance dashboard API | Implemented and Verified | Phase Seven feature tests pass. |
| Date and currency dashboard filters | Implemented and Verified | Frontend query parameters map to backend `from`, `to`, and `currency`. |
| Currency-separated KPI cards | Implemented and Verified | Backend returns currency-grouped decimal strings; UI does not add incompatible currencies. |
| Verified cash trend | Implemented but Not Fully Verified | UI renders confirmed payments and approved expenses from existing `trends`; no browser E2E evidence recorded. |
| Historical receivables aging | Implemented and Verified | Regression test covers an older open invoice outside the selected period. |
| Pricing catalogue | Implemented and Verified | `services.title` regression test passes. |
| Shared admin shell | Implemented but Not Verified in this phase | Reuses existing admin shell/sidebar and responsive behavior. |
| Payables aging | Missing | No authoritative supplier-bill/payables module was found for this phase. |
| Recognized revenue | Unavailable | No authoritative recognition journal exists in the current schema. |
| Live payment/accounting providers | Requires Configuration / Blocked | No provider was authorized; no live execution was performed. |

No performance target is marked achieved: this phase did not run a controlled benchmark.
